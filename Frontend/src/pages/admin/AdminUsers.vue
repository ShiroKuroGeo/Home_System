<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import api from '../../hooks/useApi'

const search = ref('')
const fetching = ref(true)
const error = ref('')
const members = ref<any[]>([])
const editingId = ref<number | null>(null)
const adjustment = ref<number>(0)
const adjReason = ref('')
const adjLoading = ref(false)

const filtered = computed(() =>
    search.value.trim()
        ? members.value.filter(m =>
            m.name.toLowerCase().includes(search.value.toLowerCase()) ||
            m.username.toLowerCase().includes(search.value.toLowerCase()))
        : members.value
)

const totalBalance = computed(() => members.value.reduce((s, m) => s + Number(m.balance), 0))

function fmt(n: number) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

async function fetchMembers() {
    fetching.value = true
    error.value = ''
    try {
        const res = await api.get('/users')
        members.value = res.data
    } catch {
        error.value = 'Failed to load members.'
    } finally {
        fetching.value = false
    }
}

function openAdjust(member: any) {
    editingId.value = member.id
    adjustment.value = 0
    adjReason.value = ''
}

async function saveAdjust() {
    if (!adjReason.value.trim()) { error.value = 'Please enter a reason.'; return }
    adjLoading.value = true
    try {
        await api.post(`/users/${editingId.value}/adjust-balance`, {
            amount: adjustment.value,
            reason: adjReason.value,
        })
        editingId.value = null
        await fetchMembers()
    } catch (e: any) {
        error.value = e.response?.data?.message || 'Failed to adjust balance.'
    } finally {
        adjLoading.value = false
    }
}

onMounted(fetchMembers)
</script>

<template>
    <AdminLayout>
        <div class="page">
            <div class="page-header">
                <div>
                    <h1 class="page-title">Members</h1>
                    <p class="page-sub">Family member accounts and balances</p>
                </div>
                <div class="total-badge">
                    <p class="tb-label">TOTAL BALANCE</p>
                    <p class="tb-val">{{ fmt(totalBalance) }}</p>
                </div>
            </div>

            <div v-if="error" class="error-box">{{ error }}</div>

            <div class="search-wrap">
                <input v-model="search" class="search-input" type="text" placeholder="Search member name or username…" />
            </div>

            <div v-if="fetching" class="loading">Loading members…</div>
            <div v-else class="members-list">
                <div v-for="member in filtered" :key="member.id" class="member-card">
                    <div class="member-top">
                        <div class="member-left">
                            <div class="avatar">{{ member.name?.[0] ?? '?' }}</div>
                            <div>
                                <p class="member-name">{{ member.name }}</p>
                                <p class="member-meta">@{{ member.username }}</p>
                            </div>
                        </div>
                        <div class="member-badges">
                            <span v-if="member.active_loans_count > 0" class="badge-loan">Active Loan</span>
                            <span v-if="member.pending_requests_count > 0" class="badge-pending">{{ member.pending_requests_count }} Pending</span>
                        </div>
                    </div>

                    <div class="member-stats">
                        <div class="mstat">
                            <p class="mstat-label">BALANCE</p>
                            <p class="mstat-val accent">{{ fmt(member.balance) }}</p>
                        </div>
                        <div class="mstat">
                            <p class="mstat-label">ACTIVE LOANS</p>
                            <p class="mstat-val" :style="{ color: member.active_loans_count > 0 ? 'var(--danger)' : 'var(--text)' }">{{ member.active_loans_count }}</p>
                        </div>
                        <div class="mstat">
                            <p class="mstat-label">PENDING REQS</p>
                            <p class="mstat-val">{{ member.pending_requests_count }}</p>
                        </div>
                        <button class="adjust-btn" @click="openAdjust(member)">Adjust Balance</button>
                    </div>

                    <div v-if="editingId === member.id" class="adjust-panel">
                        <div class="adjust-row">
                            <div class="field">
                                <label class="label">ADJUSTMENT (+ or -)</label>
                                <input v-model="adjustment" class="input" type="number" placeholder="e.g. 500 or -200" />
                            </div>
                            <div class="field">
                                <label class="label">REASON</label>
                                <input v-model="adjReason" class="input" type="text" placeholder="Reason for adjustment" />
                            </div>
                        </div>
                        <div class="adjust-btns">
                            <button class="save-btn" @click="saveAdjust" :disabled="adjLoading">
                                {{ adjLoading ? 'Saving…' : 'Save' }}
                            </button>
                            <button class="cancel-btn" @click="editingId = null">Cancel</button>
                        </div>
                    </div>
                </div>
                <div v-if="!filtered.length" class="empty">No members found.</div>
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

.total-badge {
    background: var(--card-bg);
    border: 0.5px solid var(--accent);
    border-radius: 12px;
    padding: 10px 18px;
    text-align: right;
}

.tb-label {
    font-family: 'DM Mono', monospace;
    font-size: 9px;
    letter-spacing: 0.12em;
    color: var(--label);
    margin: 0 0 2px;
}

.tb-val {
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

.search-wrap {
    margin-bottom: 1.25rem;
}

.search-input {
    width: 100%;
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 10px;
    padding: 11px 16px;
    color: var(--text);
    font-size: 14px;
    font-family: 'Syne', sans-serif;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s;
}

.search-input:focus {
    border-color: var(--accent);
}

.search-input::placeholder {
    color: var(--placeholder);
}

.loading {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    color: var(--text-muted);
    padding: 2rem 0;
}

.members-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.member-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 16px;
    padding: 1.25rem;
    transition: border-color 0.15s;
}

.member-card:hover {
    border-color: var(--accent);
}

.member-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1rem;
    flex-wrap: wrap;
    gap: 8px;
}

.member-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--hover-bg);
    border: 0.5px solid var(--accent);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 16px;
    color: var(--accent);
    flex-shrink: 0;
}

.member-name {
    font-size: 15px;
    font-weight: 700;
    color: var(--text);
    margin: 0 0 2px;
}

.member-meta {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
    margin: 0;
}

.member-badges {
    display: flex;
    gap: 6px;
    align-items: center;
}

.badge-loan {
    background: #2a0d0d;
    border: 0.5px solid #5a1a1a;
    border-radius: 20px;
    padding: 3px 10px;
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: #e05c5c;
}

.badge-pending {
    background: #2a2200;
    border: 0.5px solid #5a4a00;
    border-radius: 20px;
    padding: 3px 10px;
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: #f5c542;
}

.member-stats {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto;
    gap: 1rem;
    align-items: center;
}

.mstat-label {
    font-family: 'DM Mono', monospace;
    font-size: 9px;
    letter-spacing: 0.08em;
    color: var(--label);
    margin: 0 0 4px;
}

.mstat-val {
    font-family: 'DM Mono', monospace;
    font-size: 15px;
    font-weight: 500;
    color: var(--text);
    margin: 0;
}

.mstat-val.accent {
    color: var(--accent);
}

.adjust-btn {
    background: none;
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    padding: 8px 14px;
    font-family: 'Syne', sans-serif;
    font-size: 12px;
    color: var(--text-muted);
    cursor: pointer;
    white-space: nowrap;
    transition: border-color 0.15s, color 0.15s;
}

.adjust-btn:hover {
    border-color: var(--accent);
    color: var(--accent);
}

.adjust-panel {
    border-top: 0.5px solid var(--card-border);
    margin-top: 1rem;
    padding-top: 1rem;
}

.adjust-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 10px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
}

.input {
    width: 100%;
    background: var(--input-bg);
    border: 0.5px solid var(--input-border);
    border-radius: 10px;
    padding: 10px 14px;
    color: var(--text);
    font-size: 14px;
    font-family: 'Syne', sans-serif;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s;
}

.input:focus {
    border-color: var(--input-focus);
}

.adjust-btns {
    display: flex;
    gap: 8px;
}

.save-btn {
    background: var(--accent);
    color: var(--accent-text);
    border: none;
    border-radius: 8px;
    padding: 9px 20px;
    font-family: 'Syne', sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s;
}

.save-btn:hover:not(:disabled) {
    background: var(--accent-hover);
}

.save-btn:disabled {
    background: var(--btn-dis-bg);
    color: var(--btn-dis-txt);
    cursor: not-allowed;
}

.cancel-btn {
    background: none;
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    padding: 9px 16px;
    color: var(--text-muted);
    font-family: 'Syne', sans-serif;
    font-size: 13px;
    cursor: pointer;
}

.empty {
    padding: 2rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>