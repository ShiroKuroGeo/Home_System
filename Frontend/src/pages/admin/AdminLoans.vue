<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import RequestBadge from '../../components/RequestBadge.vue'
import api from '../../hooks/useApi'

const filterStatus = ref('All')
const fetching = ref(true)
const error = ref('')
const loans = ref<any[]>([])

const filtered = computed(() =>
    filterStatus.value === 'All' ? loans.value : loans.value.filter(l => l.status === filterStatus.value)
)

const totalActive = computed(() => loans.value.filter(l => l.status === 'active').length)
const totalLoanOut = computed(() => loans.value.filter(l => l.status === 'active').reduce((s, l) => s + Number(l.remaining_balance), 0))
const totalCollected = computed(() => loans.value.reduce((s, l) => s + Number(l.total_paid), 0))

function fmt(n: number) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }
function pct(loan: any) { return Number(loan.total_due) > 0 ? Math.round((Number(loan.total_paid) / Number(loan.total_due)) * 100) : 0 }
function remaining(loan: any) { return Number(loan.total_due) - Number(loan.total_paid) }

async function fetchLoans() {
    fetching.value = true
    error.value = ''
    try {
        const res = await api.get('/loans')
        loans.value = res.data
    } catch {
        error.value = 'Failed to load loans.'
    } finally {
        fetching.value = false
    }
}

onMounted(fetchLoans)
</script>

<template>
    <AdminLayout>
        <div class="page">
            <div class="page-header">
                <h1 class="page-title">Loans</h1>
                <p class="page-sub">All family loan records</p>
            </div>

            <div v-if="error" class="error-box">{{ error }}</div>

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

            <div class="filters">
                <button v-for="s in ['All', 'pending', 'active', 'completed', 'rejected']" :key="s" class="filter-btn" :class="{ active: filterStatus === s }" @click="filterStatus = s">{{ s }}</button>
            </div>

            <div v-if="fetching" class="loading">Loading loans…</div>
            <div v-else class="loans-list">
                <div v-for="loan in filtered" :key="loan.id" class="loan-card">
                    <div class="loan-top">
                        <div class="loan-user-info">
                            <div class="avatar">{{ loan.user?.name?.[0] ?? '?' }}</div>
                            <div>
                                <p class="loan-user">{{ loan.user?.name ?? '—' }}</p>
                                <p class="loan-dates">{{ loan.created_at?.split('T')[0] }} → {{ loan.due_date ?? 'No due date' }}</p>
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
                            <p class="amt-label">INTEREST {{ loan.interest_rate }}%</p>
                            <p class="amt-val">{{ fmt(loan.interest_amount) }}</p>
                        </div>
                        <div class="amt-item">
                            <p class="amt-label">TOTAL DUE</p>
                            <p class="amt-val accent">{{ fmt(loan.total_due) }}</p>
                        </div>
                        <div class="amt-item">
                            <p class="amt-label">REMAINING</p>
                            <p class="amt-val" :style="{ color: remaining(loan) > 0 ? 'var(--danger)' : 'var(--success)' }">{{ fmt(remaining(loan)) }}</p>
                        </div>
                    </div>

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
    width: 100%;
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

.loading {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    color: var(--text-muted);
    padding: 2rem 0;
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