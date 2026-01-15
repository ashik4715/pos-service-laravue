<template>
  <div class="rounded-2xl border bg-white p-5">
    <div class="text-sm text-slate-500">{{ title }}</div>
    <div class="mt-1 text-2xl font-semibold">{{ value }}</div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  value: { type: [String, Number], required: true },
});
</script>
