<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import RequestBadge from '../../components/RequestBadge.vue'
import api from '../../hooks/useApi'

const filterType = ref('All')
const filterStatus = ref('pending')
const fetching = ref(true)
const error = ref('')
const allRequests = ref<any[]>([])
const dueDate = ref(new Date(Date.now() + 30 * 86400000).toISOString().split('T')[0])

const TYPE_COLORS: Record<string, string> = {
    'Budget': '#c9f567', 'Loan': '#5cd4c9', 'Cash In': '#4ade80', 'Emergency': '#f5c542',
}

async function fetchAll() {
    fetching.value = true
    error.value = ''
    try {
        const [budgetRes, loanRes, cashInRes] = await Promise.all([
            api.get('/budget-requests'),
            api.get('/loans'),
            api.get('/cash-ins'),
        ])
        allRequests.value = [
            ...budgetRes.data.map((r: any) => ({ ...r, requestType: 'Budget' })),
            ...loanRes.data.map((r: any) => ({ ...r, requestType: 'Loan' })),
            ...cashInRes.data.map((r: any) => ({ ...r, requestType: 'Cash In' })),
        ].sort((a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())
    } catch {
        error.value = 'Failed to load requests.'
    } finally {
        fetching.value = false
    }
}

const filtered = computed(() => allRequests.value.filter(r => {
    const typeMatch = filterType.value === 'All' || r.requestType === filterType.value
    const statusMatch = filterStatus.value === 'All' || r.status === filterStatus.value
    return typeMatch && statusMatch
}))

const pendingCount = computed(() => allRequests.value.filter(r => r.status === 'pending').length)

async function approve(req: any) {
    try {
        if (req.requestType === 'Budget') await api.post(`/budget-requests/${req.id}/approve`)
        if (req.requestType === 'Loan') await api.post(`/loans/${req.id}/approve`, { due_date: dueDate.value })
        if (req.requestType === 'Cash In') await api.post(`/cash-ins/${req.id}/approve`)
        await fetchAll()
    } catch (e: any) { error.value = e.response?.data?.message || 'Failed to approve.' }
}

async function reject(req: any) {
    try {
        if (req.requestType === 'Budget') await api.post(`/budget-requests/${req.id}/reject`)
        if (req.requestType === 'Loan') await api.post(`/loans/${req.id}/reject`)
        if (req.requestType === 'Cash In') await api.post(`/cash-ins/${req.id}/reject`)
        await fetchAll()
    } catch (e: any) { error.value = e.response?.data?.message || 'Failed to reject.' }
}

function fmt(n: number) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

onMounted(fetchAll)
</script>

<template>
    <AdminLayout>
        <div class="page">
            <div class="page-header">
                <div>
                    <h1 class="page-title">Requests</h1>
                    <p class="page-sub">Review and approve member requests</p>
                </div>
                <div class="pending-badge" v-if="pendingCount > 0">{{ pendingCount }} pending</div>
            </div>

            <div v-if="error" class="error-box">{{ error }}</div>

            <div class="filters">
                <div class="filter-group">
                    <p class="filter-label">TYPE</p>
                    <div class="filter-btns">
                        <button v-for="t in ['All', 'Budget', 'Loan', 'Cash In']" :key="t" class="filter-btn" :class="{ active: filterType === t }" @click="filterType = t">{{ t }}</button>
                    </div>
                </div>
                <div class="filter-group">
                    <p class="filter-label">STATUS</p>
                    <div class="filter-btns">
                        <button v-for="s in ['All', 'pending', 'approved', 'rejected']" :key="s" class="filter-btn" :class="{ active: filterStatus === s }" @click="filterStatus = s">{{ s }}</button>
                    </div>
                </div>
            </div>

            <!-- Loan due date (needed for approving loans) -->
            <div class="due-date-row" v-if="filterType === 'Loan' || filterType === 'All'">
                <label class="due-label">LOAN DUE DATE (for approvals)</label>
                <input v-model="dueDate" type="date" class="due-input" />
            </div>

            <div v-if="fetching" class="loading">Loading requests…</div>
            <div v-else class="table-card">
                <div class="table-header">
                    <span>Member</span><span>Type</span><span>Reason</span>
                    <span>Amount</span><span>Date</span><span>Status</span><span>Action</span>
                </div>
                <div v-for="req in filtered" :key="`${req.requestType}-${req.id}`" class="table-row">
                    <span class="cell-user">{{ req.user?.name ?? '—' }}</span>
                    <span class="cell-type" :style="{ color: TYPE_COLORS[req.requestType] }">{{ req.requestType }}</span>
                    <span class="cell-reason">{{ req.reason ?? 'Cash deposit' }}</span>
                    <span class="cell-amount">{{ fmt(req.amount) }}</span>
                    <span class="cell-date">{{ req.created_at?.split('T')[0] }}</span>
                    <span>
                        <RequestBadge :status="req.status" />
                    </span>
                    <div class="cell-actions" v-if="req.status === 'pending'">
                        <button class="approve-btn" @click="approve(req)">✓</button>
                        <button class="reject-btn" @click="reject(req)">✕</button>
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
    width: 100%;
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

.filters {
    display: flex;
    gap: 1.5rem;
    margin-bottom: 1rem;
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

.due-date-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 1.25rem;
}

.due-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.08em;
    color: var(--label);
}

.due-input {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    padding: 6px 12px;
    color: var(--text);
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    outline: none;
}

.loading {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    color: var(--text-muted);
    padding: 2rem 0;
}

.table-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 16px;
    overflow: hidden;
}

.table-header {
    display: grid;
    grid-template-columns: 100px 80px 1fr 100px 90px 90px 80px;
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
    grid-template-columns: 100px 80px 1fr 100px 90px 90px 80px;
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