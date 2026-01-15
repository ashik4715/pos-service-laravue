import axios from 'axios';

// API base: served by same Laravel app.
const http = axios.create({
  baseURL: '/api',
  timeout: 15000,
});

http.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  const tenantId = localStorage.getItem('tenant_id');

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  if (tenantId) {
    config.headers['X-Tenant-ID'] = tenantId;
  }

  return config;
});


http.interceptors.response.use(
  (res) => res,
  (err) => {
    // Normalize error shape for UI
    const data = err?.response?.data;
    const normalized = {
      status: err?.response?.status ?? 0,
      message: data?.message || err?.message || 'Request failed',
      errors: data?.errors || null,
    };
    return Promise.reject(normalized);
  }
);

export default http;
