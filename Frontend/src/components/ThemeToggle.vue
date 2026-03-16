<script setup lang="ts">
import { useThemeStore } from '../hooks/useThemeStore'

const theme = useThemeStore()
</script>

<template>
    <button class="theme-toggle" @click="theme.toggle()" :title="theme.isDark ? 'Switch to light mode' : 'Switch to dark mode'">
        <span class="icon">{{ theme.isDark ? '☀️' : '🌙' }}</span>
    </button>
</template>

<style scoped>
.theme-toggle {
    width: 38px;
    height: 38px;
    background: var(--toggle-bg);
    border: 0.5px solid var(--toggle-border);
    border-radius: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s, border-color 0.2s;
    flex-shrink: 0;
}

.theme-toggle:hover {
    border-color: var(--accent);
}

.icon {
    font-size: 16px;
    line-height: 1;
}
</style>