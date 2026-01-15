<template>
  <div class="space-y-4">
    <div class="flex items-start justify-between gap-3">
      <div>
        <h2 class="text-lg font-semibold">Orders</h2>
        <p class="text-sm text-slate-500">Orders are created via POS and are tenant-isolated. Stock is handled in DB transactions.</p>
      </div>
    </div>

    <div class="rounded-2xl border bg-white p-4">
      <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <select v-model="status" class="rounded-lg border px-3 py-2 text-sm" @change="load">
          <option value="">All statuses</option>
          <option value="pending">Pending</option>
          <option value="paid">Paid</option>
          <option value="cancelled">Cancelled</option>
        </select>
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
              <th class="py-2">#</th>
              <th class="py-2">Created</th>
              <th class="py-2">Customer</th>
              <th class="py-2">Status</th>
              <th class="py-2">Total</th>
              <th class="py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="o in items" :key="o.id" class="border-t">
              <td class="py-2 font-medium">{{ o.id }}</td>
              <td class="py-2">{{ fmtDate(o.created_at) }}</td>
              <td class="py-2">{{ o.customer?.name || '-' }}</td>
              <td class="py-2">
                <span
                  class="rounded-full border px-2 py-0.5 text-xs"
                  :class="badge(o.status)"
                >
                  {{ o.status }}
                </span>
              </td>
              <td class="py-2">{{ money(o.total_amount) }}</td>
              <td class="py-2 text-right">
                <button class="rounded-lg border px-3 py-1.5 text-xs hover:bg-slate-50" @click="open(o)">
                  View
                </button>
              </td>
            </tr>

            <tr v-if="!loading && items.length === 0">
              <td colspan="6" class="py-10 text-center text-slate-500">No orders found.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <Paginator :links="links" @go="go" />
    </div>

    <!-- Drawer/Modal -->
    <div v-if="drawer.open" class="fixed inset-0 z-50 flex items-stretch justify-end bg-black/30">
      <div class="h-full w-full max-w-xl overflow-y-auto bg-white p-6 shadow">
        <div class="flex items-start justify-between">
          <div>
            <h3 class="text-lg font-semibold">Order #{{ drawer.order?.id }}</h3>
            <p class="text-sm text-slate-500">{{ fmtDate(drawer.order?.created_at) }}</p>
          </div>
          <button class="rounded-lg border px-2 py-1 text-sm hover:bg-slate-50" @click="close">✕</button>
        </div>

        <div class="mt-4 rounded-xl border p-4">
          <div class="flex items-center justify-between">
            <div>
              <div class="text-sm text-slate-500">Customer</div>
              <div class="text-sm font-medium">{{ drawer.order?.customer?.name || '-' }}</div>
            </div>
            <div class="text-right">
              <div class="text-sm text-slate-500">Total</div>
              <div class="text-lg font-semibold">{{ money(drawer.order?.total_amount) }}</div>
            </div>
          </div>
        </div>

        <div class="mt-4">
          <h4 class="text-sm font-semibold">Items</h4>
          <div class="mt-2 overflow-x-auto rounded-xl border">
            <table class="w-full text-left text-sm">
              <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                  <th class="px-3 py-2">Product</th>
                  <th class="px-3 py-2">Qty</th>
                  <th class="px-3 py-2">Unit</th>
                  <th class="px-3 py-2">Line</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="it in drawer.order?.items || []" :key="it.id" class="border-t">
                  <td class="px-3 py-2">{{ it.product?.name || it.product_id }}</td>
                  <td class="px-3 py-2">{{ it.qty }}</td>
                  <td class="px-3 py-2">{{ money(it.unit_price) }}</td>
                  <td class="px-3 py-2">{{ money(it.line_total) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-if="drawer.error" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
          {{ drawer.error }}
        </div>

        <div class="mt-6 flex flex-wrap gap-2">
          <button
            v-if="drawer.order?.status !== 'paid' && drawer.order?.status !== 'cancelled'"
            class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white"
            :disabled="drawer.working"
            @click="setStatus('paid')"
          >
            Mark Paid
          </button>

          <button
            v-if="drawer.order?.status !== 'cancelled'"
            class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-medium text-rose-700"
            :disabled="drawer.working"
            @click="cancel"
          >
            Cancel Order
          </button>
        </div>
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
const status = ref('');

const drawer = reactive({ open: false, order: null, working: false, error: '' });

function money(v) {
  const n = Number(v || 0);
  return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function fmtDate(s) {
  if (!s) return '-';
  const d = new Date(s);
  return d.toLocaleString();
}

function badge(s) {
  if (s === 'paid') return 'bg-emerald-50 border-emerald-200 text-emerald-700';
  if (s === 'cancelled') return 'bg-rose-50 border-rose-200 text-rose-700';
  return 'bg-amber-50 border-amber-200 text-amber-700';
}

async function load() {
  loading.value = true;
  try {
    const res = await http.get(`/orders?per_page=${perPage.value}`);
    let data = res.data?.data || [];
    if (status.value) data = data.filter((o) => o.status === status.value);
    items.value = data;
    links.value = res.data?.links || [];
  } finally {
    loading.value = false;
  }
}

function go(url) {
  if (!url) return;
  http.get(url).then((res) => {
    let data = res.data?.data || [];
    if (status.value) data = data.filter((o) => o.status === status.value);
    items.value = data;
    links.value = res.data?.links || [];
  });
}

async function open(o) {
  drawer.error = '';
  drawer.open = true;
  drawer.order = null;
  const res = await http.get(`/orders/${o.id}`);
  drawer.order = res.data;
}

function close() {
  drawer.open = false;
  drawer.order = null;
  drawer.error = '';
}

async function setStatus(next) {
  if (!drawer.order) return;
  drawer.working = true;
  drawer.error = '';
  try {
    const res = await http.patch(`/orders/${drawer.order.id}/status`, { status: next });
    drawer.order = res.data;
    await load();
  } catch (e) {
    drawer.error = e?.message || 'Failed';
  } finally {
    drawer.working = false;
  }
}

async function cancel() {
  if (!drawer.order) return;
  if (!confirm('Cancel this order? Stock will be restored.')) return;
  drawer.working = true;
  drawer.error = '';
  try {
    const res = await http.post(`/orders/${drawer.order.id}/cancel`);
    drawer.order = res.data?.order;
    await load();
  } catch (e) {
    drawer.error = e?.message || 'Failed';
  } finally {
    drawer.working = false;
  }
}

onMounted(() => {
  load().catch(() => {});
});
</script>
