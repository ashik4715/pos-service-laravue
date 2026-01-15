<template>
  <div class="space-y-4">
    <div class="rounded-2xl border bg-white p-5">
      <h2 class="text-lg font-semibold">Dashboard</h2>
      <p class="mt-1 text-sm text-slate-500">
        Welcome back! Here is a quick overview of your store's performance.
      </p>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
      <StatCard 
        title="Products" 
        :value="stats.products" 
        class="border-l-4 border-l-blue-500"
      />
      <StatCard 
        title="Customers" 
        :value="stats.customers" 
        class="border-l-4 border-l-emerald-500"
      />
      <StatCard 
        title="Orders" 
        :value="stats.orders" 
        class="border-l-4 border-l-amber-500"
      />
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import http from '../api/http';
import StatCard from '../components/StatCard.vue';

const loading = ref(false);
const stats = reactive({
  products: '-',
  customers: '-',
  orders: '-'
});

async function loadStats() {
  loading.value = true;
  try {
    // Calling your new single endpoint
    const res = await http.get('/dashboard-stats');
    
    // Assigning the counts directly from the response
    stats.products = res.data.products ?? 0;
    stats.customers = res.data.customers ?? 0;
    stats.orders = res.data.orders ?? 0;
  } catch (error) {
    console.error("Dashboard Load Error:", error);
    // Reset to 0 on failure so the UI doesn't look broken
    stats.products = 0;
    stats.customers = 0;
    stats.orders = 0;
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadStats();
});
</script>