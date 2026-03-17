<script setup lang="ts">
defineProps<{
    label: string
    value: string
    sub?: string
    accent?: boolean
    danger?: boolean
    success?: boolean
}>()
</script>

<template>
    <div class="stat-card" :class="{ accent, danger, success }">
        <p class="stat-label">{{ label }}</p>
        <p class="stat-value">{{ value }}</p>
        <p v-if="sub" class="stat-sub">{{ sub }}</p>
    </div>
</template>

<style scoped>
.stat-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 1rem 1.25rem;
    transition: background 0.25s;
}

.stat-card.accent {
    border-color: var(--accent);
}

.stat-card.danger {
    border-color: var(--danger);
}

.stat-card.success {
    border-color: var(--success);
}

.stat-label {
    font-family: 'Rajdhani', sans-serif;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 6px;
}

.stat-value {
    font-size: 22px;
    font-weight: 800;
    color: var(--text);
    letter-spacing: -0.04em;
    margin: 0 0 2px;
}

.stat-card.accent .stat-value {
    color: var(--accent);
}

.stat-card.danger .stat-value {
    color: var(--danger);
}

.stat-card.success .stat-value {
    color: var(--success);
}

.stat-sub {
    font-family: 'Rajdhani', sans-serif;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}
</style>