<template>
  <div class="space-y-4">
    <div>
      <h2 class="text-lg font-semibold">Point of Sale</h2>
      <p class="text-sm text-slate-500">Build an order, validate stock server-side, and checkout (create order).</p>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
      <div class="md:col-span-2 rounded-2xl border bg-white p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
          <div class="text-sm font-semibold">Add Items</div>
          <button class="rounded-lg border px-3 py-2 text-sm hover:bg-slate-50" @click="load">
            Refresh
          </button>
        </div>

        <div class="flex flex-col gap-3 md:flex-row">
          <select v-model.number="draft.product_id" class="w-full rounded-lg border px-3 py-2 text-sm">
            <option :value="0">Select a product…</option>
            <option v-for="p in products" :key="p.id" :value="p.id">
              {{ p.name }} ({{ p.sku }}) — Stock: {{ p.stock_qty }}
            </option>
          </select>
          <input v-model.number="draft.qty" type="number" min="1" class="w-full rounded-lg border px-3 py-2 text-sm md:w-32" />
          <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white" @click="addItem">
            Add
          </button>
        </div>

        <div class="mt-4 overflow-x-auto rounded-xl border">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
              <tr>
                <th class="px-3 py-2">Product</th>
                <th class="px-3 py-2">Qty</th>
                <th class="px-3 py-2">Unit</th>
                <th class="px-3 py-2">Line</th>
                <th class="px-3 py-2"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(it, idx) in cart" :key="idx" class="border-t">
                <td class="px-3 py-2 font-medium">{{ it.product.name }}</td>
                <td class="px-3 py-2">
                  <input v-model.number="it.qty" type="number" min="1" class="w-24 rounded-lg border px-2 py-1 text-sm" />
                </td>
                <td class="px-3 py-2">{{ money(it.product.price) }}</td>
                <td class="px-3 py-2">{{ money(it.product.price * it.qty) }}</td>
                <td class="px-3 py-2 text-right">
                  <button class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700" @click="cart.splice(idx, 1)">
                    Remove
                  </button>
                </td>
              </tr>
              <tr v-if="cart.length === 0">
                <td colspan="5" class="px-3 py-10 text-center text-slate-500">No items added yet.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="rounded-2xl border bg-white p-4">
        <div class="text-sm font-semibold">Checkout</div>

        <div class="mt-3">
          <label class="text-sm font-medium">Customer (optional)</label>
          <select v-model.number="customer_id" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm">
            <option :value="0">Walk-in / none</option>
            <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>

        <div class="mt-4 rounded-xl border p-4">
          <div class="flex items-center justify-between">
            <div class="text-sm text-slate-500">Total</div>
            <div class="text-xl font-semibold">{{ money(total) }}</div>
          </div>
          <div class="mt-1 text-xs text-slate-500">Stock is validated & deducted server-side in a DB transaction.</div>
        </div>

        <div v-if="error" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
          {{ error }}
        </div>

        <button
          class="mt-4 w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-60"
          :disabled="placing || cart.length === 0"
          @click="checkout"
        >
          {{ placing ? 'Placing…' : 'Create Order' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import http from '../api/http';

const products = ref([]);
const customers = ref([]);
const cart = reactive([]);
const customer_id = ref(0);

const draft = reactive({ product_id: 0, qty: 1 });
const placing = ref(false);
const error = ref('');

function money(v) {
  const n = Number(v || 0);
  return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

const total = computed(() => cart.reduce((sum, it) => sum + Number(it.product.price) * Number(it.qty), 0));

async function load() {
  const [p, c] = await Promise.all([
    http.get('/products?per_page=100'),
    http.get('/customers?per_page=100'),
  ]);
  products.value = p.data?.data || [];
  customers.value = c.data?.data || [];
}

function addItem() {
  error.value = '';
  const pid = Number(draft.product_id);
  const qty = Number(draft.qty);
  if (!pid || qty < 1) return;
  const p = products.value.find((x) => x.id === pid);
  if (!p) return;

  const existing = cart.find((x) => x.product.id === pid);
  if (existing) {
    existing.qty += qty;
  } else {
    cart.push({ product: p, qty });
  }

  draft.product_id = 0;
  draft.qty = 1;
}

async function checkout() {
  placing.value = true;
  error.value = '';
  try {
    const payload = {
      customer_id: customer_id.value || null,
      items: cart.map((it) => ({ product_id: it.product.id, qty: Number(it.qty) })),
    };
    await http.post('/orders', payload);
    cart.splice(0, cart.length);
    customer_id.value = 0;
    await load();
    alert('Order created (pending). You can mark it paid from Orders.');
  } catch (e) {
    error.value = e?.errors ? Object.values(e.errors).flat().join(' ') : e?.message || 'Checkout failed.';
  } finally {
    placing.value = false;
  }
}

onMounted(() => {
  load().catch(() => {});
});
</script>
