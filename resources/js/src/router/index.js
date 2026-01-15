import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

import Login from '../pages/Login.vue';
import AppLayout from '../layouts/AppLayout.vue';
import Dashboard from '../pages/Dashboard.vue';
import Products from '../pages/Products.vue';
import Customers from '../pages/Customers.vue';
import Orders from '../pages/Orders.vue';
import Pos from '../pages/Pos.vue';
import Reports from '../pages/Reports.vue';

const routes = [
  {
    path: '/login',
    name: 'login',
    component: Login,
    meta: { public: true },
  },
  {
    path: '/',
    component: AppLayout,
    children: [
      { path: '', name: 'dashboard', component: Dashboard },
      { path: 'products', name: 'products', component: Products },
      { path: 'customers', name: 'customers', component: Customers },
      { path: 'pos', name: 'pos', component: Pos },
      { path: 'orders', name: 'orders', component: Orders },
      { path: 'reports', name: 'reports', component: Reports },
    ],
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach((to) => {
  const auth = useAuthStore();
  if (!auth.isReady) auth.hydrate();

  if (to.meta.public) return true;

  const hasToken = auth.isAuthenticated;
  if (!hasToken) return { name: 'login' };

  // tenant is required for every call because backend enforces X-Tenant-ID
  const tenantId = localStorage.getItem('tenant_id');
  if (!tenantId) return { name: 'login' };

  return true;
});

export default router;
