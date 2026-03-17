<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import StatCard from '../../components/StatCard.vue'
import RequestBadge from '../../components/RequestBadge.vue'
import api from '../../hooks/useApi'

const tomax = ref(0)
const maxBudget = ref(0)
const maxLoan = ref(0)
const maxEmerg = ref(0)
const totalUsers = ref(0)
const totalActiveLoans = ref(0)
const pendingRequests = ref(0)
const totalCashInToday = ref(0)
const pendingList = ref<any[]>([])
const recentActivity = ref<any[]>([])
const fetching = ref(true)
const error = ref('')

function fmt(n: number) {
    return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 })
}

async function fetchDashboard() {
    fetching.value = true
    error.value = ''
    try {
        const [tomaxRes, usersRes, budgetRes, loanRes, cashInRes, txnRes] = await Promise.all([
            api.get('/tomax'),
            api.get('/users'),
            api.get('/budget-requests'),
            api.get('/loans'),
            api.get('/cash-ins'),
            api.get('/transactions'),
        ])

        tomax.value = tomaxRes.data.amount
        maxBudget.value = tomaxRes.data.max_budget
        maxLoan.value = tomaxRes.data.max_loan
        maxEmerg.value = tomaxRes.data.max_emergency

        totalUsers.value = usersRes.data.length
        totalActiveLoans.value = loanRes.data.filter((l: any) => l.status === 'active').length

        const allPending = [
            ...budgetRes.data.filter((r: any) => r.status === 'pending').map((r: any) => ({ ...r, requestType: 'Budget' })),
            ...loanRes.data.filter((r: any) => r.status === 'pending').map((r: any) => ({ ...r, requestType: 'Loan' })),
            ...cashInRes.data.filter((r: any) => r.status === 'pending').map((r: any) => ({ ...r, requestType: 'Cash In' })),
        ].sort((a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())

        pendingList.value = allPending.slice(0, 5)
        pendingRequests.value = allPending.length

        const today = new Date().toISOString().split('T')[0]
        totalCashInToday.value = cashInRes.data
            .filter((c: any) => c.status === 'approved' && c.confirmed_at?.startsWith(today))
            .reduce((s: number, c: any) => s + Number(c.amount), 0)

        recentActivity.value = txnRes.data.transactions?.slice(0, 5) ?? []

    } catch {
        error.value = 'Failed to load dashboard.'
    } finally {
        fetching.value = false
    }
}

async function approve(item: any) {
    try {
        if (item.requestType === 'Budget') await api.post(`/budget-requests/${item.id}/approve`)
        else if (item.requestType === 'Loan') await api.post(`/loans/${item.id}/approve`, { due_date: new Date(Date.now() + 30 * 86400000).toISOString().split('T')[0] })
        else if (item.requestType === 'Cash In') await api.post(`/cash-ins/${item.id}/approve`)
        await fetchDashboard()
    } catch (e: any) {
        error.value = e.response?.data?.message || 'Failed to approve.'
    }
}

async function reject(item: any) {
    try {
        if (item.requestType === 'Budget') await api.post(`/budget-requests/${item.id}/reject`)
        else if (item.requestType === 'Loan') await api.post(`/loans/${item.id}/reject`)
        else if (item.requestType === 'Cash In') await api.post(`/cash-ins/${item.id}/reject`)
        await fetchDashboard()
    } catch (e: any) {
        error.value = e.response?.data?.message || 'Failed to reject.'
    }
}

onMounted(fetchDashboard)
</script>

<template>
    <AdminLayout>
        <div class="page">

            <div class="page-header">
                <div>
                    <h1 class="page-title">Admin Dashboard</h1>
                    <p class="page-sub">Family Micro-Finance Overview</p>
                </div>
                <RouterLink to="/admin/tomax" class="tomax-badge">
                    <span class="tomax-label">TOMAX</span>
                    <span class="tomax-val">{{ fmt(tomax) }}</span>
                </RouterLink>
            </div>

            <div v-if="error" class="error-box">{{ error }}</div>
            <div v-if="fetching" class="loading">Loading dashboard…</div>

            <template v-else>
                <div class="stats-grid">
                    <StatCard label="TOTAL MEMBERS" :value="String(totalUsers)" />
                    <StatCard label="ACTIVE LOANS" :value="String(totalActiveLoans)" danger />
                    <StatCard label="PENDING REQUESTS" :value="String(pendingRequests)" :accent="pendingRequests > 0" />
                    <StatCard label="CASH IN TODAY" :value="fmt(totalCashInToday)" success />
                </div>

                <div class="limits-row">
                    <div class="limit-card">
                        <p class="limit-label">MAX BUDGET REQUEST</p>
                        <p class="limit-val">{{ fmt(maxBudget) }}</p>
                        <p class="limit-sub">10% of Tomax</p>
                    </div>
                    <div class="limit-card">
                        <p class="limit-label">MAX LOAN</p>
                        <p class="limit-val">{{ fmt(maxLoan) }}</p>
                        <p class="limit-sub">30% of Tomax</p>
                    </div>
                    <div class="limit-card">
                        <p class="limit-label">MAX EMERGENCY</p>
                        <p class="limit-val">{{ fmt(maxEmerg) }}</p>
                        <p class="limit-sub">5% of Tomax</p>
                    </div>
                </div>

                <div class="two-col">
                    <div class="section">
                        <div class="section-header">
                            <p class="section-label">PENDING REQUESTS</p>
                            <RouterLink to="/admin/requests" class="see-all">See all →</RouterLink>
                        </div>
                        <div class="list-card">
                            <div v-for="req in pendingList" :key="`${req.requestType}-${req.id}`" class="list-row">
                                <div class="req-info">
                                    <p class="req-user">{{ req.user?.name ?? '—' }} <span class="req-type">· {{ req.requestType }}</span></p>
                                    <p class="req-date">{{ req.created_at?.split('T')[0] }}</p>
                                </div>
                                <p class="req-amount">{{ fmt(req.amount) }}</p>
                                <div class="action-btns">
                                    <button class="approve-btn" @click="approve(req)">✓</button>
                                    <button class="reject-btn" @click="reject(req)">✕</button>
                                </div>
                            </div>
                            <div v-if="!pendingList.length" class="empty">No pending requests.</div>
                        </div>
                    </div>

                    <div class="section">
                        <p class="section-label">RECENT TRANSACTIONS</p>
                        <div class="list-card">
                            <div v-for="txn in recentActivity" :key="txn.id" class="activity-row">
                                <span class="act-dot" :class="txn.type === 'in' ? 'success' : 'danger'" />
                                <div class="act-info">
                                    <p class="act-label">{{ txn.description }}</p>
                                    <p class="act-time">{{ txn.date }} · {{ txn.user?.name }}</p>
                                </div>
                                <span class="act-amount" :class="txn.type">{{ txn.type === 'in' ? '+' : '-' }}{{ fmt(txn.amount) }}</span>
                            </div>
                            <div v-if="!recentActivity.length" class="empty">No transactions yet.</div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </AdminLayout>
</template>

<style scoped>
.page {
    width: 100%;
}

.page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 1.5rem;
    gap: 1rem;
    flex-wrap: wrap;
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

.tomax-badge {
    background: var(--card-bg);
    border: 0.5px solid var(--accent);
    border-radius: 12px;
    padding: 10px 18px;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    transition: background 0.15s;
}

.tomax-badge:hover {
    background: var(--hover-bg);
}

.tomax-label {
    font-family: 'DM Mono', monospace;
    font-size: 9px;
    letter-spacing: 0.12em;
    color: var(--accent);
    margin: 0 0 2px;
}

.tomax-val {
    font-size: 20px;
    font-weight: 800;
    color: var(--accent);
    letter-spacing: -0.04em;
    margin: 0;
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

.loading {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    color: var(--text-muted);
    padding: 2rem 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 1.25rem;
}

.limits-row {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 1.5rem;
}

.limit-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 12px;
    padding: 1rem 1.25rem;
}

.limit-label {
    font-family: 'DM Mono', monospace;
    font-size: 9px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 6px;
}

.limit-val {
    font-size: 18px;
    font-weight: 800;
    color: var(--text);
    letter-spacing: -0.03em;
    margin: 0 0 2px;
}

.limit-sub {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
    margin: 0;
}

.two-col {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.25rem;
}

.section {}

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
    margin-bottom: 10px;
}

.list-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    overflow: hidden;
}

.list-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 1rem;
    border-bottom: 0.5px solid var(--card-border);
}

.list-row:last-child {
    border-bottom: none;
}

.req-info {
    flex: 1;
}

.req-user {
    font-size: 13px;
    font-weight: 600;
    color: var(--text);
    margin: 0 0 2px;
}

.req-type {
    font-weight: 400;
    color: var(--text-muted);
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
    color: var(--text);
}

.action-btns {
    display: flex;
    gap: 6px;
}

.approve-btn,
.reject-btn {
    width: 28px;
    height: 28px;
    border-radius: 7px;
    border: none;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.15s;
}

.approve-btn {
    background: #0d2a14;
    color: #4ade80;
}

.approve-btn:hover {
    opacity: 0.8;
}

.reject-btn {
    background: #2a0d0d;
    color: #e05c5c;
}

.reject-btn:hover {
    opacity: 0.8;
}

.activity-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 1rem;
    border-bottom: 0.5px solid var(--card-border);
}

.activity-row:last-child {
    border-bottom: none;
}

.act-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

.act-dot.success {
    background: var(--success);
}

.act-dot.danger {
    background: var(--danger);
}

.act-info {
    flex: 1;
}

.act-label {
    font-size: 13px;
    color: var(--text);
    margin: 0 0 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.act-time {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}

.act-amount {
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.act-amount.in {
    color: var(--success);
}

.act-amount.out {
    color: var(--danger);
}

.empty {
    padding: 1.5rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>