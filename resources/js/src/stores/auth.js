import { defineStore } from 'pinia';
import http from '../api/http';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    isReady: false,
  }),
  getters: {
    isAuthenticated: (s) => Boolean(localStorage.getItem('auth_token')),
    role: (s) => s.user?.role ?? null,
  },
  actions: {
    hydrate() {
      // If your API returns user data with login only, keep user in localStorage for page reloads.
      const raw = localStorage.getItem('auth_user');
      this.user = raw ? JSON.parse(raw) : null;
      this.isReady = true;
    },
    async login({ email, password }) {
      const res = await http.post('/auth/login', { email, password });

      const token = res.data?.token;
      const user = res.data?.user;

      if (!token) {
        throw { status: 500, message: 'Login response missing token' };
      }

      localStorage.setItem('auth_token', token);

      if (user) {
        localStorage.setItem('auth_user', JSON.stringify(user));
        localStorage.setItem('tenant_id', user.tenant_id); // important
        this.user = user;
      }
    },
    async logout() {
      try {
        await http.post('/auth/logout');
      } finally {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        // keep tenant_id so user can relog quickly
        this.user = null;
      }
    },
  },
});
