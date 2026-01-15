<template>
  <div class="min-h-screen">
    <header class="sticky top-0 z-10 border-b bg-white dark:bg-slate-500 dark:text-white">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
        
        <div class="flex items-center gap-3">
          <div class="h-9 w-9 rounded-xl bg-slate-900" />
          <div>
            <div class="text-sm font-semibold">POS-Service</div>
            <div class="text-xs text-slate-500">Tenant: {{ tenantId || '-' }}</div>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <ThemeToggle />
          <div class="text-right">
            <div class="text-sm font-medium">{{ auth.user?.name || 'User' }}</div>
            <div class="text-xs text-slate-500">{{ auth.user?.role || '' }}</div>
          </div>
          
          <button
            class="rounded-lg border px-3 py-2 text-sm hover:bg-slate-50"
            @click="onLogout"
          >
            Logout
          </button>
        </div>
      </div>
    </header>

    <div class="mx-auto grid max-w-6xl grid-cols-12 gap-4 px-4 py-6">
      <aside class="col-span-12 md:col-span-3">
        <nav class="rounded-xl border bg-white dark:bg-slate-400 p-2">
          <NavLink to="/" label="Dashboard" />
          <NavLink to="/products" label="Products" />
          <NavLink to="/customers" label="Customers" />
          <NavLink to="/pos" label="POS" />
          <NavLink to="/orders" label="Orders" />
          <NavLink to="/reports" label="Reports" />
        </nav>
      </aside>

      <main class="col-span-12 md:col-span-9">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { RouterView, useRouter } from 'vue-router';
import NavLink from '../components/NavLink.vue';
import ThemeToggle from '../components/ThemeToggle.vue';

import { useAuthStore } from '../stores/auth';

const router = useRouter();
const auth = useAuthStore();
const tenantId = computed(() => localStorage.getItem('tenant_id'));

async function onLogout() {
  await auth.logout();
  router.push({ name: 'login' });
}
</script>
