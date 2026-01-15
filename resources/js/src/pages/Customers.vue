<template>
  <div class="space-y-4">
    <div class="flex items-start justify-between gap-3">
      <div>
        <h2 class="text-lg font-semibold">Customers</h2>
        <p class="text-sm text-slate-500">Tenant-scoped customer directory.</p>
      </div>
      <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white" @click="openCreate">Add Customer</button>
    </div>

    <div class="rounded-2xl border bg-white p-4">
      <div class="mb-3 flex items-center justify-between gap-3">
        <input v-model.trim="q" class="w-full max-w-sm rounded-lg border px-3 py-2 text-sm" placeholder="Search by name/phone/email…" @keyup.enter="load" />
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
              <th class="py-2">Phone</th>
              <th class="py-2">Email</th>
              <th class="py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in items" :key="c.id" class="border-t">
              <td class="py-2 font-medium">{{ c.name }}</td>
              <td class="py-2">{{ c.phone || '-' }}</td>
              <td class="py-2">{{ c.email || '-' }}</td>
              <td class="py-2 text-right">
                <button class="rounded-lg border px-3 py-1.5 text-xs hover:bg-slate-50" @click="openEdit(c)">Edit</button>
                <button class="ml-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700 hover:bg-rose-100" @click="remove(c)">Delete</button>
              </td>
            </tr>
            <tr v-if="!loading && items.length === 0">
              <td colspan="4" class="py-10 text-center text-slate-500">No customers found.</td>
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
            <h3 class="text-lg font-semibold">{{ modal.mode === 'create' ? 'Add Customer' : 'Edit Customer' }}</h3>
            <p class="text-sm text-slate-500">All data is isolated by tenant.</p>
          </div>
          <button class="rounded-lg border px-2 py-1 text-sm hover:bg-slate-50" @click="close">✕</button>
        </div>

        <form class="mt-5 space-y-3" @submit.prevent="save">
          <div>
            <label class="text-sm font-medium">Name</label>
            <input v-model.trim="form.name" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm" required />
          </div>
          <div>
            <label class="text-sm font-medium">Phone</label>
            <input v-model.trim="form.phone" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm" placeholder="Optional" />
          </div>
          <div>
            <label class="text-sm font-medium">Email</label>
            <input v-model.trim="form.email" type="email" class="mt-1 w-full rounded-lg border px-3 py-2 text-sm" placeholder="Optional" />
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

const modal = reactive({ open: false, mode: 'create', saving: false, error: '', id: null });
const form = reactive({ name: '', phone: '', email: '' });

function resetForm() {
  form.name = '';
  form.phone = '';
  form.email = '';
}

async function load() {
  loading.value = true;
  try {
    const res = await http.get(`/customers?per_page=${perPage.value}`);
    items.value = res.data?.data || [];
    links.value = res.data?.links || [];
  } finally {
    loading.value = false;
  }
}

function go(url) {
  if (!url) return;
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

function openEdit(c) {
  modal.open = true;
  modal.mode = 'edit';
  modal.error = '';
  modal.id = c.id;
  form.name = c.name;
  form.phone = c.phone || '';
  form.email = c.email || '';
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
      await http.post('/customers', { ...form });
    } else {
      await http.put(`/customers/${modal.id}`, { ...form });
    }
    close();
    await load();
  } catch (e) {
    modal.error = e?.errors ? Object.values(e.errors).flat().join(' ') : e?.message || 'Failed to save.';
  } finally {
    modal.saving = false;
  }
}

async function remove(c) {
  if (!confirm(`Delete customer "${c.name}"?`)) return;
  try {
    await http.delete(`/customers/${c.id}`);
    await load();
  } catch (e) {
    alert(e?.message || 'Delete failed');
  }
}

onMounted(() => {
  load().catch(() => {});
});
</script>
