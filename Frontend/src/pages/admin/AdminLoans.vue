<script setup lang="ts">
import { ref, computed } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import RequestBadge from '../../components/RequestBadge.vue'

interface Loan {
    id: number
    user: string
    amount: number
    interest: number
    totalDue: number
    paid: number
    status: string
    startDate: string
    dueDate: string
}

const filterStatus = ref('All')

const loans = ref<Loan[]>([
    { id: 1, user: 'Ana', amount: 2000, interest: 5, totalDue: 2100, paid: 2100, status: 'Completed', startDate: '2025-02-01', dueDate: '2025-03-01' },
    { id: 2, user: 'John', amount: 3000, interest: 5, totalDue: 3150, paid: 500, status: 'Active', startDate: '2025-03-01', dueDate: '2025-04-01' },
    { id: 3, user: 'Maria', amount: 1500, interest: 5, totalDue: 1575, paid: 800, status: 'Active', startDate: '2025-03-05', dueDate: '2025-04-05' },
    { id: 4, user: 'Pedro', amount: 2500, interest: 5, totalDue: 2625, paid: 0, status: 'Pending', startDate: '2025-03-15', dueDate: '2025-04-15' },
    { id: 5, user: 'Ana', amount: 1000, interest: 5, totalDue: 1050, paid: 1050, status: 'Completed', startDate: '2025-01-01', dueDate: '2025-02-01' },
])

const filtered = computed(() => filterStatus.value === 'All' ? loans.value : loans.value.filter(l => l.status === filterStatus.value))

const totalActive = computed(() => loans.value.filter(l => l.status === 'Active').length)
const totalLoanOut = computed(() => loans.value.filter(l => l.status === 'Active').reduce((s, l) => s + l.totalDue, 0))
const totalCollected = computed(() => loans.value.reduce((s, l) => s + l.paid, 0))

function fmt(n: number) { return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }
function pct(loan: Loan) { return Math.round((loan.paid / loan.totalDue) * 100) }
function remaining(loan: Loan) { return loan.totalDue - loan.paid }
</script>

<template>
    <AdminLayout>
        <div class="page">

            <div class="page-header">
                <div>
                    <h1 class="page-title">Loans</h1>
                    <p class="page-sub">All family loan records</p>
                </div>
            </div>

            <!-- Summary -->
            <div class="stats-row">
                <div class="stat-card danger">
                    <p class="s-label">ACTIVE LOANS</p>
                    <p class="s-val">{{ totalActive }}</p>
                </div>
                <div class="stat-card warning">
                    <p class="s-label">TOTAL OUTSTANDING</p>
                    <p class="s-val">{{ fmt(totalLoanOut) }}</p>
                </div>
                <div class="stat-card success">
                    <p class="s-label">TOTAL COLLECTED</p>
                    <p class="s-val">{{ fmt(totalCollected) }}</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters">
                <button v-for="s in ['All', 'Pending', 'Active', 'Completed', 'Rejected']" :key="s" class="filter-btn" :class="{ active: filterStatus === s }" @click="filterStatus = s">{{ s }}</button>
            </div>

            <!-- Loans List -->
            <div class="loans-list">
                <div v-for="loan in filtered" :key="loan.id" class="loan-card">
                    <div class="loan-top">
                        <div class="loan-user-info">
                            <div class="avatar">{{ loan.user[0] }}</div>
                            <div>
                                <p class="loan-user">{{ loan.user }}</p>
                                <p class="loan-dates">{{ loan.startDate }} → {{ loan.dueDate }}</p>
                            </div>
                        </div>
                        <RequestBadge :status="loan.status" />
                    </div>

                    <div class="loan-amounts">
                        <div class="amt-item">
                            <p class="amt-label">LOAN</p>
                            <p class="amt-val">{{ fmt(loan.amount) }}</p>
                        </div>
                        <div class="amt-item">
                            <p class="amt-label">INTEREST {{ loan.interest }}%</p>
                            <p class="amt-val">{{ fmt(loan.amount * loan.interest / 100) }}</p>
                        </div>
                        <div class="amt-item">
                            <p class="amt-label">TOTAL DUE</p>
                            <p class="amt-val accent">{{ fmt(loan.totalDue) }}</p>
                        </div>
                        <div class="amt-item">
                            <p class="amt-label">REMAINING</p>
                            <p class="amt-val" :style="{ color: remaining(loan) > 0 ? 'var(--danger)' : 'var(--success)' }">
                                {{ fmt(remaining(loan)) }}
                            </p>
                        </div>
                    </div>

                    <!-- Progress -->
                    <div class="prog-wrap">
                        <div class="prog-bar">
                            <div class="prog-fill" :style="{ width: pct(loan) + '%' }" />
                        </div>
                        <span class="prog-pct">{{ pct(loan) }}% paid</span>
                    </div>
                </div>

                <div v-if="!filtered.length" class="empty">No loans found.</div>
            </div>

        </div>
    </AdminLayout>
</template>

<style scoped>
.page {
    max-width: 800px;
}

.page-header {
    margin-bottom: 1.5rem;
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

.stats-row {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 1.25rem;
}

.stat-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 1rem 1.25rem;
}

.stat-card.danger {
    border-color: var(--danger);
}

.stat-card.warning {
    border-color: #f5c542;
}

.stat-card.success {
    border-color: var(--success);
}

.s-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 6px;
}

.s-val {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.04em;
    margin: 0;
    color: var(--text);
}

.stat-card.danger .s-val {
    color: var(--danger);
}

.stat-card.warning .s-val {
    color: #f5c542;
}

.stat-card.success .s-val {
    color: var(--success);
}

.filters {
    display: flex;
    gap: 6px;
    margin-bottom: 1.25rem;
    flex-wrap: wrap;
}

.filter-btn {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    padding: 6px 14px;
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

.loans-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.loan-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 16px;
    padding: 1.25rem;
}

.loan-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1rem;
}

.loan-user-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--hover-bg);
    border: 0.5px solid var(--accent);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 14px;
    color: var(--accent);
    flex-shrink: 0;
}

.loan-user {
    font-size: 14px;
    font-weight: 700;
    color: var(--text);
    margin: 0 0 2px;
}

.loan-dates {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
    margin: 0;
}

.loan-amounts {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.amt-label {
    font-family: 'DM Mono', monospace;
    font-size: 9px;
    letter-spacing: 0.08em;
    color: var(--label);
    margin: 0 0 4px;
}

.amt-val {
    font-family: 'DM Mono', monospace;
    font-size: 14px;
    font-weight: 500;
    color: var(--text);
    margin: 0;
}

.amt-val.accent {
    color: var(--accent);
}

.prog-wrap {
    display: flex;
    align-items: center;
    gap: 10px;
}

.prog-bar {
    flex: 1;
    height: 5px;
    background: var(--input-bg);
    border-radius: 3px;
    overflow: hidden;
}

.prog-fill {
    height: 100%;
    background: var(--accent);
    border-radius: 3px;
    transition: width 0.4s ease;
}

.prog-pct {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    white-space: nowrap;
}

.empty {
    padding: 2rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>