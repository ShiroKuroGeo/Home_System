<script setup lang="ts">
import { ref, computed } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import StatCard from '../../components/StatCard.vue'
import RequestBadge from '../../components/RequestBadge.vue'

const tomax = ref(10000)
const totalUsers = ref(5)
const totalActiveLoans = ref(3)
const totalCashInToday = ref(1500)
const pendingRequests = ref(4)

const maxBudget = computed(() => tomax.value * 0.10)
const maxLoan = computed(() => tomax.value * 0.30)
const maxEmerg = computed(() => tomax.value * 0.05)

function fmt(n: number) {
    return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 })
}

const recentRequests = ref([
    { id: 1, user: 'Ana', type: 'Budget', amount: 800, status: 'Pending', date: '2025-03-15' },
    { id: 2, user: 'John', type: 'Loan', amount: 2500, status: 'Pending', date: '2025-03-15' },
    { id: 3, user: 'Maria', type: 'Cash In', amount: 500, status: 'Pending', date: '2025-03-14' },
    { id: 4, user: 'Pedro', type: 'Budget', amount: 1000, status: 'Approved', date: '2025-03-14' },
])

const recentActivity = ref([
    { label: 'Ana\'s budget approved', time: '2 hrs ago', type: 'success' },
    { label: 'John submitted a loan request', time: '3 hrs ago', type: 'warning' },
    { label: 'Maria cashed in ₱500', time: '5 hrs ago', type: 'info' },
    { label: 'Pedro\'s loan payment ₱300', time: '1 day ago', type: 'success' },
    { label: 'Tomax updated to ₱10,000', time: '2 days ago', type: 'info' },
])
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

            <!-- Stats -->
            <div class="stats-grid">
                <StatCard label="TOTAL MEMBERS" :value="String(totalUsers)" />
                <StatCard label="ACTIVE LOANS" :value="String(totalActiveLoans)" danger />
                <StatCard label="PENDING REQUESTS" :value="String(pendingRequests)" :accent="pendingRequests > 0" />
                <StatCard label="CASH IN TODAY" :value="fmt(totalCashInToday)" success />
            </div>

            <!-- Tomax Limits -->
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

                <!-- Pending Requests -->
                <div class="section">
                    <div class="section-header">
                        <p class="section-label">PENDING REQUESTS</p>
                        <RouterLink to="/admin/requests" class="see-all">See all →</RouterLink>
                    </div>
                    <div class="list-card">
                        <div v-for="req in recentRequests.filter(r => r.status === 'Pending')" :key="req.id" class="list-row">
                            <div class="req-info">
                                <p class="req-user">{{ req.user }} <span class="req-type">· {{ req.type }}</span></p>
                                <p class="req-date">{{ req.date }}</p>
                            </div>
                            <p class="req-amount">{{ fmt(req.amount) }}</p>
                            <div class="action-btns">
                                <button class="approve-btn">✓</button>
                                <button class="reject-btn">✕</button>
                            </div>
                        </div>
                        <div v-if="!recentRequests.filter(r => r.status === 'Pending').length" class="empty">
                            No pending requests.
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="section">
                    <p class="section-label">RECENT ACTIVITY</p>
                    <div class="list-card">
                        <div v-for="(act, i) in recentActivity" :key="i" class="activity-row">
                            <span class="act-dot" :class="act.type" />
                            <div class="act-info">
                                <p class="act-label">{{ act.label }}</p>
                                <p class="act-time">{{ act.time }}</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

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

.section {
    z-index: 1000;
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
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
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
    align-items: flex-start;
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
    margin-top: 4px;
}

.act-dot.success {
    background: var(--success);
}

.act-dot.warning {
    background: #f5c542;
}

.act-dot.info {
    background: #5cd4c9;
}

.act-info {
    flex: 1;
}

.act-label {
    font-size: 13px;
    color: var(--text);
    margin: 0 0 2px;
}

.act-time {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}

.empty {
    padding: 1.5rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>