<template>
  <RouterLink
    :to="to"
    class="flex items-center rounded-lg px-3 py-2 text-sm"
    :class="isActive ? 'bg-slate-900 text-white' : 'text-slate-500 hover:bg-slate-50'"
  >
    {{ label }}
  </RouterLink>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';

const props = defineProps({
  to: { type: [String, Object], required: true },
  label: { type: String, required: true },
});

const route = useRoute();
const isActive = computed(() => {
  const target = typeof props.to === 'string' ? props.to : props.to.path;
  if (!target) return false;
  if (target === '/' && route.path === '/') return true;
  return target !== '/' && route.path.startsWith(target);
});
</script>
