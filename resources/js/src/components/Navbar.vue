<script setup>
import { useThemeStore } from '../stores/theme';
const theme = useThemeStore();
</script>

<template>
  <div class="flex items-center gap-2">
    <button
        class="rounded-lg border px-3 py-2 text-xs"
        @click="theme.setMode('light')"
    >
        ☀️
    </button>
    <button
        class="rounded-lg border px-3 py-2 text-xs"
        @click="theme.setMode('dark')"
    >
        🌙
    </button>
    <button
        class="rounded-lg border px-3 py-2 text-xs"
        @click="theme.setMode('system')"
    >
        🖥️
    </button>
  </div>
</template>