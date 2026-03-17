<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import StatCard from '../../components/StatCard.vue'
import TransactionItem from '../../components/TransactionItem.vue'
import { useAuthStore } from '../../hooks/useAuthStore'
import api from '../../hooks/useApi'

const auth = useAuthStore()

const balance = ref(0)
const loanRemaining = ref(0)
const totalCashIn = ref(0)
const maxBudget = ref(0)
const maxLoan = ref(0)
const activeLoan = ref<any>(null)
const recentTransactions = ref<any[]>([])
const loading = ref(true)
const error = ref('')

function fmt(n: number) {
    return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 })
}

async function fetchDashboard() {
    loading.value = true
    error.value = ''
    try {
        // Fetch all in parallel
        const [meRes, tomaxRes, txnRes, loanRes, cashInRes] = await Promise.all([
            api.get('/auth/me'),
            api.get('/tomax'),
            api.get('/transactions?per_page=5'),
            api.get('/loans/active').catch(() => ({ data: null })),
            api.get('/cash-ins'),
        ])

        balance.value = meRes.data.balance
        maxBudget.value = tomaxRes.data.max_budget
        maxLoan.value = tomaxRes.data.max_loan
        activeLoan.value = loanRes.data
        recentTransactions.value = txnRes.data.transactions?.slice(0, 5) ?? []
        loanRemaining.value = activeLoan.value?.remaining_balance ?? 0

        // Total approved cash ins
        totalCashIn.value = cashInRes.data
            .filter((c: any) => c.status === 'approved')
            .reduce((s: number, c: any) => s + Number(c.amount), 0)

    } catch (e) {
        error.value = 'Failed to load dashboard.'
    } finally {
        loading.value = false
    }
}

onMounted(fetchDashboard)
</script>

<template>
    <UserLayout>
        <div class="page">

            <div class="page-header">
                <div>
                    <h1 class="page-title">Dashboard</h1>
                    <p class="page-sub">Welcome back, {{ auth.username }}</p>
                </div>
                <button class="refresh-btn" @click="fetchDashboard" :disabled="loading">
                    {{ loading ? '…' : '↻' }}
                </button>
            </div>

            <div v-if="loading" class="loading">Loading dashboard…</div>
            <div v-else-if="error" class="error-box">{{ error }}</div>

            <template v-else>
                <div class="stats-grid">
                    <StatCard label="MY BALANCE" :value="fmt(balance)" accent />
                    <StatCard label="LOAN REMAINING" :value="fmt(loanRemaining)" danger />
                    <StatCard label="TOTAL CASH IN" :value="fmt(totalCashIn)" success />
                    <StatCard label="MAX BUDGET REQ" :value="fmt(maxBudget)" :sub="`10% of Tomax`" />
                </div>

                <div class="section">
                    <p class="section-label">QUICK ACTIONS</p>
                    <div class="actions-grid">
                        <RouterLink to="/user/budget" class="action-card">
                            <span class="action-icon">₱</span>
                            <span class="action-label">Request Budget</span>
                            <span class="action-limit">Max {{ fmt(maxBudget) }}</span>
                        </RouterLink>
                        <RouterLink to="/user/loan" class="action-card">
                            <span class="action-icon">◎</span>
                            <span class="action-label">Request Loan</span>
                            <span class="action-limit">Max {{ fmt(maxLoan) }}</span>
                        </RouterLink>
                        <RouterLink to="/user/cashin" class="action-card">
                            <span class="action-icon">↓</span>
                            <span class="action-label">Cash In</span>
                            <span class="action-limit">Fixed amounts</span>
                        </RouterLink>
                        <RouterLink to="/user/expenses" class="action-card">
                            <span class="action-icon">◈</span>
                            <span class="action-label">Add Expense</span>
                            <span class="action-limit">Track spending</span>
                        </RouterLink>
                    </div>
                </div>

                <div v-if="activeLoan" class="section">
                    <p class="section-label">ACTIVE LOAN</p>
                    <div class="loan-card">
                        <div class="loan-info">
                            <p class="loan-label">Remaining Balance</p>
                            <p class="loan-amount">{{ fmt(activeLoan.remaining_balance) }}</p>
                        </div>
                        <RouterLink to="/user/payment" class="pay-btn">Pay Now</RouterLink>
                    </div>
                </div>

                <div class="section">
                    <div class="section-header">
                        <p class="section-label">RECENT TRANSACTIONS</p>
                        <RouterLink to="/user/history" class="see-all">See all →</RouterLink>
                    </div>
                    <div class="txn-card">
                        <TransactionItem v-for="txn in recentTransactions" :key="txn.id" :type="txn.type" :description="txn.description" :amount="txn.amount" :date="txn.date" :category="txn.source" />
                        <div v-if="!recentTransactions.length" class="empty">No transactions yet.</div>
                    </div>
                </div>
            </template>

        </div>
    </UserLayout>
</template>

<style scoped>
.page {
    width: 100%;
}

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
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

.refresh-btn {
    background: none;
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    width: 34px;
    height: 34px;
    color: var(--text-muted);
    cursor: pointer;
    font-size: 16px;
    transition: border-color 0.15s, color 0.15s;
}

.refresh-btn:hover {
    border-color: var(--accent);
    color: var(--accent);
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
    margin-bottom: 1rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 1.5rem;
}

.section {
    margin-bottom: 1.5rem;
}

.section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.section-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 10px;
}

.see-all {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--accent);
    text-decoration: none;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.action-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 1.25rem 1rem;
    display: flex;
    flex-direction: column;
    gap: 4px;
    text-decoration: none;
    transition: border-color 0.15s;
}

.action-card:hover {
    border-color: var(--accent);
}

.action-icon {
    font-size: 20px;
    color: var(--accent);
    margin-bottom: 4px;
}

.action-label {
    font-size: 14px;
    font-weight: 700;
    color: var(--text);
}

.action-limit {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
}

.loan-card {
    background: var(--card-bg);
    border: 0.5px solid var(--danger);
    border-radius: 14px;
    padding: 1rem 1.25rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.loan-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
    margin: 0 0 4px;
}

.loan-amount {
    font-size: 20px;
    font-weight: 800;
    color: var(--danger);
    letter-spacing: -0.04em;
    margin: 0;
}

.pay-btn {
    background: var(--danger);
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 10px 20px;
    font-size: 13px;
    font-weight: 700;
    font-family: 'Syne', sans-serif;
    cursor: pointer;
    text-decoration: none;
}

.txn-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 0.25rem 1.25rem;
}

.empty {
    padding: 1.5rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>