<template>
  <div v-if="links?.length" class="mt-4 flex flex-wrap gap-2">
    <button
      v-for="(l, idx) in links"
      :key="idx"
      class="rounded-lg border px-3 py-1.5 text-sm"
      :class="l.active ? 'bg-slate-900 text-white border-slate-900' : 'hover:bg-slate-50'"
      :disabled="!l.url"
      @click="$emit('go', l.url)"
      v-html="sanitize(l.label)"
    />
  </div>
</template>

<script setup>
defineProps({
  links: { type: Array, default: () => [] },
});

// Laravel's paginator returns labels like "&laquo; Previous".
function sanitize(label) {
  return label;
}
</script>
