<template>
  <div class="mx-auto mt-16 max-w-md">
    <div class="rounded-2xl border bg-white p-6 shadow-sm">
      <h1 class="text-xl font-semibold">Login</h1>

      <form class="mt-6 space-y-4" @submit.prevent="onSubmit">
        <!-- <div>
          <label class="text-sm font-medium">Tenant ID</label>
          <input
            v-model.trim="form.tenantId"
            class="mt-1 w-full rounded-lg border px-3 py-2"
            placeholder="e.g. 1 or 6b1f..."
            required
          />
        </div> -->

        <div>
          <label class="text-sm font-medium">Email</label>
          <input
            v-model.trim="form.email"
            type="email"
            class="mt-1 w-full rounded-lg border px-3 py-2"
            placeholder="owner@example.com"
            required
          />
        </div>

        <div>
          <label class="text-sm font-medium">Password</label>
          <input
            v-model="form.password"
            type="password"
            class="mt-1 w-full rounded-lg border px-3 py-2"
            placeholder="••••••••"
            required
          />
        </div>

        <div v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
          {{ error }}
        </div>

        <button
          class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:opacity-95 disabled:opacity-60"
          :disabled="loading"
        >
          {{ loading ? 'Logging in…' : 'Login' }}
        </button>
      </form>

      <div class="mt-4 text-xs text-slate-500">
        Tip: Tenant isolation is enforced by the backend. If Tenant ID mismatches your user, you will get 403.
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const router = useRouter();
const auth = useAuthStore();

const loading = ref(false);
const error = ref('');

const form = reactive({
  // tenantId: localStorage.getItem('tenant_id') || '',
  email: '',
  password: '',
});

async function onSubmit() {
  error.value = '';
  loading.value = true;
  try {
    await auth.login({ ...form });
    router.push({ name: 'dashboard' });
  } catch (e) {
    error.value = e?.message || 'Login failed';
  } finally {
    loading.value = false;
  }
}
</script>
