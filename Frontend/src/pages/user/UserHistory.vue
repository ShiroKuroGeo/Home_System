<script setup lang="ts">
import { ref, computed } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import TransactionItem from '../../components/TransactionItem.vue'

const filterType = ref<'all' | 'in' | 'out'>('all')
const filterCat = ref('All')

const transactions = ref([
    { type: 'in' as const, description: 'Salary', amount: 5000, date: '2025-03-01', category: 'Salary & Income' },
    { type: 'in' as const, description: 'Budget Approved', amount: 1000, date: '2025-03-05', category: 'Budget' },
    { type: 'out' as const, description: 'Food Expense', amount: 200, date: '2025-03-05', category: 'Food' },
    { type: 'in' as const, description: 'Cash In', amount: 500, date: '2025-03-08', category: 'Cash In' },
    { type: 'out' as const, description: 'Transport', amount: 100, date: '2025-03-09', category: 'Transport' },
    { type: 'out' as const, description: 'Loan Payment', amount: 300, date: '2025-03-10', category: 'Loan' },
    { type: 'out' as const, description: 'School supplies', amount: 120, date: '2025-03-12', category: 'School' },
    { type: 'in' as const, description: 'Loan Approved', amount: 1500, date: '2025-03-13', category: 'Loan' },
    { type: 'out' as const, description: 'Globe load', amount: 50, date: '2025-03-14', category: 'Load & Data' },
    { type: 'out' as const, description: 'Jollibee', amount: 180, date: '2025-03-15', category: 'Food' },
])

const categories = computed(() => ['All', ...new Set(transactions.value.map(t => t.category))])

const filtered = computed(() => transactions.value.filter(t => {
    const typeMatch = filterType.value === 'all' || t.type === filterType.value
    const catMatch = filterCat.value === 'All' || t.category === filterCat.value
    return typeMatch && catMatch
}))

const totalIn = computed(() => filtered.value.filter(t => t.type === 'in').reduce((s, t) => s + t.amount, 0))
const totalOut = computed(() => filtered.value.filter(t => t.type === 'out').reduce((s, t) => s + t.amount, 0))

function fmt(n: number) { return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }
</script>

<template>
    <UserLayout>
        <div class="page">

            <div class="page-header">
                <h1 class="page-title">Transaction History</h1>
                <p class="page-sub">Full record of all your transactions</p>
            </div>

            <!-- Totals -->
            <div class="summary-row">
                <div class="summary-card success">
                    <p class="s-label">TOTAL IN</p>
                    <p class="s-val">{{ fmt(totalIn) }}</p>
                </div>
                <div class="summary-card danger">
                    <p class="s-label">TOTAL OUT</p>
                    <p class="s-val">{{ fmt(totalOut) }}</p>
                </div>
                <div class="summary-card" :class="totalIn - totalOut >= 0 ? 'success' : 'danger'">
                    <p class="s-label">NET</p>
                    <p class="s-val">{{ fmt(Math.abs(totalIn - totalOut)) }}</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters">
                <div class="filter-group">
                    <button class="filter-btn" :class="{ active: filterType === 'all' }" @click="filterType = 'all'">All</button>
                    <button class="filter-btn" :class="{ active: filterType === 'in' }" @click="filterType = 'in'">Cash In</button>
                    <button class="filter-btn" :class="{ active: filterType === 'out' }" @click="filterType = 'out'">Cash Out</button>
                </div>
                <select v-model="filterCat" class="cat-select">
                    <option v-for="cat in categories" :key="cat">{{ cat }}</option>
                </select>
            </div>

            <!-- List -->
            <div class="txn-card">
                <TransactionItem v-for="(txn, i) in filtered" :key="i" :type="txn.type" :description="txn.description" :amount="txn.amount" :date="txn.date" :category="txn.category" />
                <div v-if="!filtered.length" class="empty">No transactions found.</div>
            </div>

        </div>
    </UserLayout>
</template>

<style scoped>
.page {
    max-width: 700px;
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