<script setup lang="ts">
import { ref, onMounted } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import RequestBadge from '../../components/RequestBadge.vue'
import api from '../../hooks/useApi'

const FIXED_AMOUNTS = [10, 50, 100, 500, 1000]
const selected = ref<number | null>(null)
const loading = ref(false)
const fetching = ref(true)
const submitted = ref(false)
const error = ref('')
const history = ref<any[]>([])

function fmt(n: number) {
    return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 })
}

async function fetchHistory() {
    fetching.value = true
    try {
        const res = await api.get('/cash-ins')
        history.value = res.data
    } catch {
        error.value = 'Failed to load history.'
    } finally {
        fetching.value = false
    }
}

async function submit() {
    if (!selected.value) return
    loading.value = true
    error.value = ''
    try {
        await api.post('/cash-ins', { amount: selected.value })
        selected.value = null
        submitted.value = true
        setTimeout(() => submitted.value = false, 3000)
        await fetchHistory()
    } catch (e: any) {
        error.value = e.response?.data?.message || 'Failed to submit cash-in.'
    } finally {
        loading.value = false
    }
}

onMounted(fetchHistory)
</script>

<template>
    <UserLayout>
        <div class="page">
            <div class="page-header">
                <h1 class="page-title">Cash In</h1>
                <p class="page-sub">Select a fixed amount to deposit into the system</p>
            </div>

            <div v-if="submitted" class="success-box">Cash-in request submitted! Admin will confirm your deposit.</div>
            <div v-if="error" class="error-box">{{ error }}</div>

            <div class="card">
                <p class="card-title">Select Amount</p>
                <div class="amounts-grid">
                    <button v-for="amt in FIXED_AMOUNTS" :key="amt" class="amount-btn" :class="{ selected: selected === amt }" @click="selected = amt">
                        {{ fmt(amt) }}
                    </button>
                </div>
                <div v-if="selected" class="selected-preview">
                    <p class="preview-label">SELECTED AMOUNT</p>
                    <p class="preview-amount">{{ fmt(selected) }}</p>
                </div>
                <button class="btn" @click="submit" :disabled="!selected || loading">
                    <span v-if="loading" class="spinner" />
                    {{ loading ? 'Submitting…' : selected ? `Cash In ${fmt(selected)}` : 'Select an amount' }}
                </button>
                <p class="hint">Admin must confirm your physical cash deposit before it reflects in the system</p>
            </div>

            <div class="section">
                <p class="section-label">CASH-IN HISTORY</p>
                <div v-if="fetching" class="empty">Loading…</div>
                <div v-else class="requests-list">
                    <div v-for="item in history" :key="item.id" class="request-row">
                        <div class="req-info">
                            <p class="req-reason">Cash Deposit</p>
                            <p class="req-date">{{ item.created_at?.split('T')[0] }}</p>
                        </div>
                        <p class="req-amount">{{ fmt(item.amount) }}</p>
                        <RequestBadge :status="item.status" />
                    </div>
                    <div v-if="!history.length" class="empty">No cash-in records yet.</div>
                </div>
            </div>
        </div>
    </UserLayout>
</template>

<style scoped>
.page {
    width: 100%;
}

.page-header {
    margin-bottom: 1.25rem;
}

.page-title {
    font-size: 24px;
    font-weight: 800;
    color: var(--text);
    letter-spacing: -0.04em;
    margin: 0 0 2px;
}

.page-sub {
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
    margin: 0;
}

.success-box {
    background: #0d2a14;
    border: 0.5px solid #1a5c2a;
    border-radius: 10px;
    padding: 12px 16px;
    color: #4ade80;
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    margin-bottom: 1.25rem;
}

.error-box {
    background: var(--err-bg);
    border: 0.5px solid var(--err-border);
    border-radius: 10px;
    padding: 12px 14px;
    color: var(--err-txt);
    font-size: 13px;
    font-family: 'DM Mono', monospace;
    margin-bottom: 1.25rem;
}

.card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
}

.card-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--text);
    margin: 0 0 1.25rem;
}

.amounts-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 1.25rem;
}

.amount-btn {
    background: var(--input-bg);
    border: 0.5px solid var(--input-border);
    border-radius: 12px;
    padding: 18px 10px;
    font-size: 18px;
    font-weight: 800;
    font-family: 'Syne', sans-serif;
    color: var(--text);
    cursor: pointer;
    transition: border-color 0.15s, color 0.15s;
}

.amount-btn:hover {
    border-color: var(--accent);
    color: var(--accent);
}

.amount-btn.selected {
    border-color: var(--accent);
    background: var(--hover-bg);
    color: var(--accent);
}

.selected-preview {
    text-align: center;
    margin-bottom: 1.25rem;
}

.preview-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 4px;
}

.preview-amount {
    font-size: 32px;
    font-weight: 800;
    color: var(--accent);
    letter-spacing: -0.04em;
    margin: 0;
}

.btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    background: var(--accent);
    color: var(--accent-text);
    border: none;
    border-radius: 12px;
    padding: 13px;
    font-size: 15px;
    font-weight: 700;
    font-family: 'Syne', sans-serif;
    cursor: pointer;
    transition: background 0.15s;
}

.btn:hover:not(:disabled) {
    background: var(--accent-hover);
}

.btn:disabled {
    background: var(--btn-dis-bg);
    color: var(--btn-dis-txt);
    cursor: not-allowed;
}

.hint {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
    text-align: center;
    margin: 10px 0 0;
    line-height: 1.6;
}

.spinner {
    width: 14px;
    height: 14px;
    border: 2px solid var(--spinner-track);
    border-top-color: var(--accent-text);
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

.section-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 10px;
}

.requests-list {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    overflow: hidden;
}

.request-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 1.25rem;
    border-bottom: 0.5px solid var(--card-border);
}

.request-row:last-child {
    border-bottom: none;
}

.req-info {
    flex: 1;
}

.req-reason {
    font-size: 13px;
    color: var(--text);
    margin: 0 0 2px;
}

.req-date {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}

.req-amount {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    font-weight: 500;
    color: var(--success);
}

.empty {
    padding: 1.5rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>