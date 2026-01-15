<template>
  <div class="space-y-4">
    <div class="flex items-start justify-between gap-3">
      <div>
        <h2 class="text-lg font-semibold">Products</h2>
        <p class="text-sm text-slate-500">Tenant-scoped products with SKU uniqueness per tenant.</p>
      </div>
      <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white" @click="openCreate">
        Add Product
      </button>
    </div>

    <div class="rounded-2xl border bg-white p-4">
      <div class="mb-3 flex items-center justify-between gap-3">
        <input v-model.trim="q" class="w-full max-w-sm rounded-lg border px-3 py-2 text-sm" placeholder="Search by name/SKU…" @keyup.enter="load" />
        <select v-model.number="perPage" class="rounded-lg border px-3 py-2 text-sm" @change="load">
          <option :value="10">10</option>
          <option :value="15">15</option>
          <option :value="25">25</option>
        </select>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="text-xs text-slate-500">
            <tr>
              <th class="py-2">Name</th>
              <th class="py-2">SKU</th>
              <th class="py-2">Price</th>
              <th class="py-2">Stock</th>
              <th class="py-2">Low Stock</th>
              <th class="py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in items" :key="p.id" class="border-t">
              <td class="py-2 font-medium">{{ p.name }}</td>
              <td class="py-2">{{ p.sku }}</td>
              <td class="py-2">{{ money(p.price) }}</td>
              <td class="py-2">
                <span :class="p.stock_qty <= p.low_stock_threshold ? 'text-rose-600 font-medium' : ''">
                  {{ p.stock_qty }}
                </span>
              </td>
              <td class="py-2">{{ p.low_stock_threshold }}</td>
              <td class="py-2 text-right">
                <button class="rounded-lg border px-3 py-1.5 text-xs hover:bg-slate-50" @click="openEdit(p)">
                  Edit
                </button>
                <button class="ml-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700 hover:bg-rose-100" @click="remove(p)">
                  Delete
                </button>
              </td>
            </tr>

            <tr v-if="!loading && items.length === 0">
              <td colspan="6" class="py-10 text-center text-slate-500">No products found.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <Paginator :links="links" @go="go" />
    </div>

    <!-- Modal -->
    <div v-if="modal.open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-4">
      <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow">
        <div class="flex items-start justify-between">
          <div>
            <h3 class="text-lg font-semibold">{{ modal.mode === 'create' ? 'Add Product' : 'Edit Product' }}</h3>
            <p class="text-sm text-slate-500">SKU must be unique within the tenant.</p>
          </div>
          <button class="rounded-lg border px-2 py-1 text-sm hover:bg-slate-50" @click="close">✕</button>
        </div>

        <form class="mt-5 space-y-3" @submit.prevent="save">
          <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div class="md:col-span-2">
              <label class="text-sm font-medium">Name</label>
              <input v-model.trim="form.name" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm" required />
            </div>
            <div>
              <label class="text-sm font-medium">SKU</label>
              <input v-model.trim="form.sku" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm" required />
            </div>
            <div>
              <label class="text-sm font-medium">Price</label>
              <input v-model.number="form.price" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm" required />
            </div>
            <div>
              <label class="text-sm font-medium">Stock Qty</label>
              <input v-model.number="form.stock_qty" type="number" min="0" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm" required />
            </div>
            <div>
              <label class="text-sm font-medium">Low Stock Threshold</label>
              <input v-model.number="form.low_stock_threshold" type="number" min="0" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm" required />
            </div>
          </div>

          <div v-if="modal.error" class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
            {{ modal.error }}
          </div>

          <div class="mt-4 flex justify-end gap-2">
            <button type="button" class="rounded-lg border px-4 py-2 text-sm hover:bg-slate-50" @click="close">Cancel</button>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white" :disabled="modal.saving">
              {{ modal.saving ? 'Saving…' : 'Save' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import http from '../api/http';
import Paginator from '../components/Paginator.vue';

const loading = ref(false);
const items = ref([]);
const links = ref([]);
const perPage = ref(15);
const q = ref('');
const currentUrl = ref(null);

const modal = reactive({
  open: false,
  mode: 'create',
  saving: false,
  error: '',
  id: null,
});

const form = reactive({
  name: '',
  sku: '',
  price: 0,
  stock_qty: 0,
  low_stock_threshold: 0,
});

function resetForm() {
  form.name = '';
  form.sku = '';
  form.price = 0;
  form.stock_qty = 0;
  form.low_stock_threshold = 0;
}

function money(v) {
  const n = Number(v || 0);
  return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

async function load(url = null) {
  loading.value = true;
  try {
    const endpoint = url ? url.replace(location.origin, '') : `/api/products?per_page=${perPage.value}`;
    const res = await http.get(endpoint.replace('/api', ''));

    // Laravel paginator shape
    items.value = res.data?.data || [];
    links.value = res.data?.links || [];
    currentUrl.value = res.data?.path || null;
  } finally {
    loading.value = false;
  }
}

function go(url) {
  if (!url) return;
  // Laravel returns absolute URLs
  const relative = url.replace(location.origin, '');
  const apiPath = relative.startsWith('/api') ? relative : relative.replace('/products', '/api/products');
  // easiest: call the absolute URL directly by using axios without baseURL
  http.get(url).then((res) => {
    items.value = res.data?.data || [];
    links.value = res.data?.links || [];
  });
}

function openCreate() {
  modal.open = true;
  modal.mode = 'create';
  modal.error = '';
  modal.id = null;
  resetForm();
}

function openEdit(p) {
  modal.open = true;
  modal.mode = 'edit';
  modal.error = '';
  modal.id = p.id;
  form.name = p.name;
  form.sku = p.sku;
  form.price = Number(p.price);
  form.stock_qty = Number(p.stock_qty);
  form.low_stock_threshold = Number(p.low_stock_threshold);
}

function close() {
  modal.open = false;
  modal.error = '';
}

async function save() {
  modal.saving = true;
  modal.error = '';
  try {
    if (modal.mode === 'create') {
      await http.post('/products', { ...form });
    } else {
      await http.put(`/products/${modal.id}`, { ...form });
    }
    close();
    await load();
  } catch (e) {
    modal.error = e?.errors ? Object.values(e.errors).flat().join(' ') : e?.message || 'Failed to save.';
  } finally {
    modal.saving = false;
  }
}

async function remove(p) {
  if (!confirm(`Delete product "${p.name}"?`)) return;
  try {
    await http.delete(`/products/${p.id}`);
    await load();
  } catch (e) {
    alert(e?.message || 'Delete failed');
  }
}

onMounted(() => {
  load().catch(() => {});
});
</script>
