<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import TransactionItem from '../../components/TransactionItem.vue'
import api from '../../hooks/useApi'

const filterType = ref<'all' | 'in' | 'out'>('all')
const filterSrc = ref('all')
const fetching = ref(true)
const error = ref('')
const transactions = ref<any[]>([])
const totalIn = ref(0)
const totalOut = ref(0)
const net = ref(0)

const SOURCES = ['all', 'budget_request', 'loan', 'loan_payment', 'cash_in', 'expense', 'manual']

const filtered = computed(() => transactions.value.filter(t => {
    const typeMatch = filterType.value === 'all' || t.type === filterType.value
    const srcMatch = filterSrc.value === 'all' || t.source === filterSrc.value
    return typeMatch && srcMatch
}))

function fmt(n: number) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

async function fetchTransactions() {
    fetching.value = true
    error.value = ''
    try {
        const res = await api.get('/transactions')
        transactions.value = res.data.transactions
        totalIn.value = res.data.total_in
        totalOut.value = res.data.total_out
        net.value = res.data.net
    } catch {
        error.value = 'Failed to load transactions.'
    } finally {
        fetching.value = false
    }
}

onMounted(fetchTransactions)
</script>

<template>
    <UserLayout>
        <div class="page">
            <div class="page-header">
                <h1 class="page-title">Transaction History</h1>
                <p class="page-sub">Full record of all your transactions</p>
            </div>

            <div class="summary-row">
                <div class="summary-card success">
                    <p class="s-label">TOTAL IN</p>
                    <p class="s-val">{{ fmt(totalIn) }}</p>
                </div>
                <div class="summary-card danger">
                    <p class="s-label">TOTAL OUT</p>
                    <p class="s-val">{{ fmt(totalOut) }}</p>
                </div>
                <div class="summary-card" :class="net >= 0 ? 'success' : 'danger'">
                    <p class="s-label">NET</p>
                    <p class="s-val">{{ fmt(Math.abs(net)) }}</p>
                </div>
            </div>

            <div class="filters">
                <div class="filter-group">
                    <button class="filter-btn" :class="{ active: filterType === 'all' }" @click="filterType = 'all'">All</button>
                    <button class="filter-btn" :class="{ active: filterType === 'in' }" @click="filterType = 'in'">Cash In</button>
                    <button class="filter-btn" :class="{ active: filterType === 'out' }" @click="filterType = 'out'">Cash Out</button>
                </div>
                <select v-model="filterSrc" class="cat-select">
                    <option v-for="s in SOURCES" :key="s" :value="s">{{ s === 'all' ? 'All Sources' : s.replace('_', ' ') }}</option>
                </select>
            </div>

            <div v-if="fetching" class="loading">Loading transactions…</div>
            <div v-else-if="error" class="error-box">{{ error }}</div>
            <div v-else class="txn-card">
                <TransactionItem v-for="txn in filtered" :key="txn.id" :type="txn.type" :description="txn.description" :amount="txn.amount" :date="txn.date" :category="txn.source" />
                <div v-if="!filtered.length" class="empty">No transactions found.</div>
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

.summary-row {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 1.25rem;
}

.summary-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 1rem 1.25rem;
}

.summary-card.success {
    border-color: var(--success);
}

.summary-card.danger {
    border-color: var(--danger);
}

.s-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 6px;
}

.s-val {
    font-size: 18px;
    font-weight: 800;
    color: var(--text);
    letter-spacing: -0.04em;
    margin: 0;
}

.summary-card.success .s-val {
    color: var(--success);
}

.summary-card.danger .s-val {
    color: var(--danger);
}

.filters {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-bottom: 1.25rem;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    gap: 6px;
}

.filter-btn {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    padding: 7px 14px;
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    cursor: pointer;
    transition: border-color 0.15s, color 0.15s;
}

.filter-btn:hover {
    border-color: var(--accent);
    color: var(--accent);
}

.filter-btn.active {
    border-color: var(--accent);
    color: var(--accent);
    background: var(--hover-bg);
}

.cat-select {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    padding: 7px 12px;
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text);
    outline: none;
    cursor: pointer;
}

.loading {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    color: var(--text-muted);
    padding: 2rem 0;
}

.error-box {
    background: var(--err-bg);
    border: 0.5px solid var(--err-border);
    border-radius: 10px;
    padding: 12px 14px;
    color: var(--err-txt);
    font-size: 13px;
    font-family: 'DM Mono', monospace;
}

.txn-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 0.25rem 1.25rem;
}

.empty {
    padding: 2rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>