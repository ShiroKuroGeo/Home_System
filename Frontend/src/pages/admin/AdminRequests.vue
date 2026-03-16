<script setup lang="ts">
import { ref, computed } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import RequestBadge from '../../components/RequestBadge.vue'

type ReqType = 'Budget' | 'Loan' | 'Cash In' | 'Emergency'
type Status = 'Pending' | 'Approved' | 'Rejected' | 'Cancelled'

interface Request {
    id: number
    user: string
    type: ReqType
    amount: number
    reason: string
    status: Status
    date: string
}

const filterType = ref<'All' | ReqType>('All')
const filterStatus = ref<'All' | Status>('Pending')

const requests = ref<Request[]>([
    { id: 1, user: 'Ana', type: 'Budget', amount: 800, reason: 'School supplies', status: 'Pending', date: '2025-03-15' },
    { id: 2, user: 'John', type: 'Loan', amount: 2500, reason: 'Emergency expense', status: 'Pending', date: '2025-03-15' },
    { id: 3, user: 'Maria', type: 'Cash In', amount: 500, reason: 'Cash deposit', status: 'Pending', date: '2025-03-14' },
    { id: 4, user: 'Pedro', type: 'Budget', amount: 1000, reason: 'Food allowance', status: 'Approved', date: '2025-03-14' },
    { id: 5, user: 'Ana', type: 'Emergency', amount: 400, reason: 'Medical emergency', status: 'Pending', date: '2025-03-13' },
    { id: 6, user: 'John', type: 'Budget', amount: 700, reason: 'Transport', status: 'Rejected', date: '2025-03-12' },
    { id: 7, user: 'Maria', type: 'Loan', amount: 1500, reason: 'School tuition', status: 'Approved', date: '2025-03-10' },
])

const filtered = computed(() => requests.value.filter(r => {
    const typeMatch = filterType.value === 'All' || r.type === filterType.value
    const statusMatch = filterStatus.value === 'All' || r.status === filterStatus.value
    return typeMatch && statusMatch
}))

const pendingCount = computed(() => requests.value.filter(r => r.status === 'Pending').length)

function approve(id: number) {
    const r = requests.value.find(r => r.id === id)
    if (r) r.status = 'Approved'
}

function reject(id: number) {
    const r = requests.value.find(r => r.id === id)
    if (r) r.status = 'Rejected'
}

function fmt(n: number) { return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

const TYPE_COLORS: Record<ReqType, string> = {
    'Budget': '#c9f567',
    'Loan': '#5cd4c9',
    'Cash In': '#4ade80',
    'Emergency': '#f5c542',
}
</script>

<template>
    <AdminLayout>
        <div class="page">

            <div class="page-header">
                <div>
                    <h1 class="page-title">Requests</h1>
                    <p class="page-sub">Review and approve member requests</p>
                </div>
                <div class="pending-badge" v-if="pendingCount > 0">
                    {{ pendingCount }} pending
                </div>
            </div>

            <!-- Filters -->
            <div class="filters">
                <div class="filter-group">
                    <p class="filter-label">TYPE</p>
                    <div class="filter-btns">
                        <button v-for="t in ['All', 'Budget', 'Loan', 'Cash In', 'Emergency']" :key="t" class="filter-btn" :class="{ active: filterType === t }" @click="filterType = t as typeof filterType">{{ t }}</button>
                    </div>
                </div>
                <div class="filter-group">
                    <p class="filter-label">STATUS</p>
                    <div class="filter-btns">
                        <button v-for="s in ['All', 'Pending', 'Approved', 'Rejected']" :key="s" class="filter-btn" :class="{ active: filterStatus === s }" @click="filterStatus = s as typeof filterStatus">{{ s }}</button>
                    </div>
                </div>
            </div>

            <!-- Requests Table -->
            <div class="table-card">
                <div class="table-header">
                    <span>Member</span>
                    <span>Type</span>
                    <span>Reason</span>
                    <span>Amount</span>
                    <span>Date</span>
                    <span>Status</span>
                    <span>Action</span>
                </div>

                <div v-for="req in filtered" :key="req.id" class="table-row">
                    <span class="cell-user">{{ req.user }}</span>
                    <span class="cell-type" :style="{ color: TYPE_COLORS[req.type] }">{{ req.type }}</span>
                    <span class="cell-reason">{{ req.reason }}</span>
                    <span class="cell-amount">{{ fmt(req.amount) }}</span>
                    <span class="cell-date">{{ req.date }}</span>
                    <span>
                        <RequestBadge :status="req.status" />
                    </span>
                    <div class="cell-actions" v-if="req.status === 'Pending'">
                        <button class="approve-btn" @click="approve(req.id)" title="Approve">✓</button>
                        <button class="reject-btn" @click="reject(req.id)" title="Reject">✕</button>
                    </div>
                    <span v-else class="cell-done">—</span>
                </div>

                <div v-if="!filtered.length" class="empty">No requests found.</div>
            </div>

        </div>
    </AdminLayout>
</template>

<style scoped>
.page {
    max-width: 960px;
}

.page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
    gap: 1rem;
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

.pending-badge {
    background: #2a2200;
    border: 0.5px solid #5a4a00;
    border-radius: 20px;
    padding: 6px 14px;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: #f5c542;
}

.filters {
    display: flex;
    gap: 1.5rem;
    margin-bottom: 1.25rem;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.filter-label {
    font-family: 'DM Mono', monospace;
    font-size: 9px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0;
}

.filter-btns {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.filter-btn {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    padding: 6px 12px;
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

.table-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 16px;
    overflow: hidden;
}

.table-header {
    display: grid;
    grid-template-columns: 80px 80px 1fr 100px 90px 90px 80px;
    gap: 10px;
    padding: 10px 1.25rem;
    background: var(--hover-bg);
    border-bottom: 0.5px solid var(--card-border);
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.08em;
    color: var(--label);
}

.table-row {
    display: grid;
    grid-template-columns: 80px 80px 1fr 100px 90px 90px 80px;
    gap: 10px;
    padding: 12px 1.25rem;
    align-items: center;
    border-bottom: 0.5px solid var(--card-border);
    transition: background 0.1s;
}

.table-row:last-child {
    border-bottom: none;
}

.table-row:hover {
    background: var(--hover-bg);
}

.cell-user {
    font-size: 13px;
    font-weight: 600;
    color: var(--text);
}

.cell-type {
    font-size: 12px;
    font-weight: 700;
    font-family: 'DM Mono', monospace;
}

.cell-reason {
    font-size: 12px;
    color: var(--text-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.cell-amount {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    font-weight: 500;
    color: var(--text);
}

.cell-date {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
}

.cell-actions {
    display: flex;
    gap: 6px;
}

.cell-done {
    color: var(--text-muted);
    font-size: 13px;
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
    opacity: 0.75;
}

.reject-btn {
    background: #2a0d0d;
    color: #e05c5c;
}

.reject-btn:hover {
    opacity: 0.75;
}

.empty {
    padding: 2rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>