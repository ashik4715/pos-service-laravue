<template>
  <div class="space-y-4">
    <div>
      <h2 class="text-lg font-semibold">Reports</h2>
      <p class="text-sm text-slate-500">Optimized report endpoints (paid orders only) with date filters.</p>
    </div>

    <div class="rounded-2xl border bg-white p-4">
      <div class="flex flex-wrap items-end gap-3">
        <div>
          <label class="text-sm font-medium">Start date</label>
          <input v-model="filters.start_date" type="date" class="mt-1 rounded-lg border px-3 py-2 text-sm" />
        </div>
        <div>
          <label class="text-sm font-medium">End date</label>
          <input v-model="filters.end_date" type="date" class="mt-1 rounded-lg border px-3 py-2 text-sm" />
        </div>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white" @click="load">
          Run
        </button>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
      <div class="rounded-2xl border bg-white p-4">
        <h3 class="text-sm font-semibold">Daily Sales Summary</h3>
        <div class="mt-3 overflow-x-auto rounded-xl border">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
              <tr>
                <th class="px-3 py-2">Day</th>
                <th class="px-3 py-2">Orders</th>
                <th class="px-3 py-2">Sales</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in daily" :key="r.day" class="border-t">
                <td class="px-3 py-2 font-medium">{{ r.day }}</td>
                <td class="px-3 py-2">{{ r.total_orders }}</td>
                <td class="px-3 py-2">{{ money(r.total_sales) }}</td>
              </tr>
              <tr v-if="daily.length === 0">
                <td colspan="3" class="px-3 py-10 text-center text-slate-500">No data.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="rounded-2xl border bg-white p-4">
        <div class="flex items-center justify-between">
          <h3 class="text-sm font-semibold">Top Selling Products</h3>
          <select v-model.number="filters.limit" class="rounded-lg border px-2 py-1.5 text-sm" @change="load">
            <option :value="5">Top 5</option>
            <option :value="10">Top 10</option>
            <option :value="20">Top 20</option>
          </select>
        </div>
        <div class="mt-3 overflow-x-auto rounded-xl border">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
              <tr>
                <th class="px-3 py-2">Product</th>
                <th class="px-3 py-2">SKU</th>
                <th class="px-3 py-2">Qty</th>
                <th class="px-3 py-2">Revenue</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in top" :key="r.id" class="border-t">
                <td class="px-3 py-2 font-medium">{{ r.name }}</td>
                <td class="px-3 py-2">{{ r.sku }}</td>
                <td class="px-3 py-2">{{ r.total_qty_sold }}</td>
                <td class="px-3 py-2">{{ money(r.total_revenue) }}</td>
              </tr>
              <tr v-if="top.length === 0">
                <td colspan="4" class="px-3 py-10 text-center text-slate-500">No data.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="rounded-2xl border bg-white p-4">
      <h3 class="text-sm font-semibold">Low Stock Products</h3>
      <div class="mt-3 overflow-x-auto rounded-xl border">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-xs text-slate-500">
            <tr>
              <th class="px-3 py-2">Name</th>
              <th class="px-3 py-2">SKU</th>
              <th class="px-3 py-2">Stock</th>
              <th class="px-3 py-2">Threshold</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in low" :key="p.id" class="border-t">
              <td class="px-3 py-2 font-medium">{{ p.name }}</td>
              <td class="px-3 py-2">{{ p.sku }}</td>
              <td class="px-3 py-2 text-rose-700 font-medium">{{ p.stock_qty }}</td>
              <td class="px-3 py-2">{{ p.low_stock_threshold }}</td>
            </tr>
            <tr v-if="low.length === 0">
              <td colspan="4" class="px-3 py-10 text-center text-slate-500">No low-stock items.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import http from '../api/http';

const daily = ref([]);
const top = ref([]);
const low = ref([]);

const filters = reactive({
  start_date: '',
  end_date: '',
  limit: 5,
});

function money(v) {
  const n = Number(v || 0);
  return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

async function load() {
  const params = {};
  if (filters.start_date) params.start_date = filters.start_date;
  if (filters.end_date) params.end_date = filters.end_date;

  const [d, t, l] = await Promise.all([
    http.get('/reports/daily-sales', { params }),
    http.get('/reports/top-selling-products', { params: { ...params, limit: filters.limit } }),
    http.get('/reports/low-stock-products'),
  ]);

  daily.value = d.data?.data || [];
  top.value = t.data?.data || [];
  low.value = l.data?.data || [];
}

onMounted(() => {
  load().catch(() => {});
});
</script>
