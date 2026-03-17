<script setup lang="ts">
defineProps<{
    type: 'in' | 'out'
    description: string
    amount: number
    date: string
    category?: string
}>()

function fmt(n: number) {
    return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 })
}
</script>

<template>
    <div class="txn-row">
        <div class="txn-dot" :class="type" />
        <div class="txn-info">
            <p class="txn-desc">{{ description }}</p>
            <p class="txn-meta">{{ date }}<span v-if="category"> · {{ category }}</span></p>
        </div>
        <span class="txn-amount" :class="type">
            {{ type === 'in' ? '+' : '-' }}{{ fmt(amount) }}
        </span>
    </div>
</template>

<style scoped>
.txn-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 0.5px solid var(--card-border);
}

.txn-row:last-child {
    border-bottom: none;
}

.txn-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

.txn-dot.in {
    background: var(--success);
}

.txn-dot.out {
    background: var(--danger);
}

.txn-info {
    flex: 1;
}

.txn-desc {
    font-size: 13px;
    color: var(--text);
    margin: 0 0 2px;
}

.txn-meta {
    font-family: 'Rajdhani', sans-serif;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}

.txn-amount {
    font-family: 'Rajdhani', sans-serif;
    font-size: 13px;
    font-weight: 500;
}

.txn-amount.in {
    color: var(--success);
}

.txn-amount.out {
    color: var(--danger);
}
</style>