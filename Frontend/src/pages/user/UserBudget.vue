<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import RequestBadge from '../../components/RequestBadge.vue'
import api from '../../hooks/useApi'

const tomax = ref(0)
const maxRequest = computed(() => tomax.value * 0.10)
const amount = ref<number | null>(null)
const reason = ref('')
const loading = ref(false)
const fetching = ref(true)
const submitted = ref(false)
const error = ref('')
const requests = ref<any[]>([])

function fmt(n: number) {
    return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 })
}

async function fetchData() {
    fetching.value = true
    try {
        const [tomaxRes, reqRes] = await Promise.all([
            api.get('/tomax'),
            api.get('/budget-requests'),
        ])
        tomax.value = tomaxRes.data.amount
        requests.value = reqRes.data
    } catch {
        error.value = 'Failed to load data.'
    } finally {
        fetching.value = false
    }
}

async function submit() {
    error.value = ''
    if (!amount.value || amount.value <= 0) { error.value = 'Please enter a valid amount.'; return }
    if (amount.value > maxRequest.value) { error.value = `Maximum request is ${fmt(maxRequest.value)} (10% of Tomax).`; return }
    if (!reason.value.trim()) { error.value = 'Please enter a reason.'; return }

    loading.value = true
    try {
        await api.post('/budget-requests', { amount: amount.value, reason: reason.value })
        amount.value = null
        reason.value = ''
        submitted.value = true
        setTimeout(() => submitted.value = false, 3000)
        await fetchData()
    } catch (e: any) {
        error.value = e.response?.data?.message || 'Failed to submit request.'
    } finally {
        loading.value = false
    }
}

async function cancel(id: number) {
    try {
        await api.post(`/budget-requests/${id}/cancel`)
        await fetchData()
    } catch (e: any) {
        error.value = e.response?.data?.message || 'Failed to cancel.'
    }
}

onMounted(fetchData)
</script>

<template>
    <UserLayout>
        <div class="page">
            <div class="page-header">
                <h1 class="page-title">Budget Request</h1>
                <p class="page-sub">Maximum request is 10% of Tomax</p>
            </div>

            <div class="info-bar">
                <div class="info-item">
                    <p class="info-label">TOMAX</p>
                    <p class="info-value">{{ fmt(tomax) }}</p>
                </div>
                <div class="divider" />
                <div class="info-item">
                    <p class="info-label">MAX YOU CAN REQUEST</p>
                    <p class="info-value accent">{{ fmt(maxRequest) }}</p>
                </div>
            </div>

            <div v-if="submitted" class="success-box">Budget request submitted! Waiting for admin approval.</div>

            <div class="card">
                <p class="card-title">New Request</p>
                <div v-if="error" class="error-box">{{ error }}</div>
                <div class="field">
                    <label class="label">AMOUNT (₱)</label>
                    <input v-model="amount" class="input" type="number" :placeholder="`Max ${fmt(maxRequest)}`" :max="maxRequest" min="1" />
                </div>
                <div class="field">
                    <label class="label">REASON</label>
                    <textarea v-model="reason" class="input textarea" placeholder="What is this budget for?" rows="3" />
                </div>
                <button class="btn" @click="submit" :disabled="loading">
                    <span v-if="loading" class="spinner" />
                    {{ loading ? 'Submitting…' : 'Submit Request' }}
                </button>
                <p class="hint">One request per day · Cannot request while a request is pending</p>
            </div>

            <div class="section">
                <p class="section-label">MY REQUESTS</p>
                <div v-if="fetching" class="empty">Loading…</div>
                <div v-else class="requests-list">
                    <div v-for="req in requests" :key="req.id" class="request-row">
                        <div class="req-info">
                            <p class="req-reason">{{ req.reason }}</p>
                            <p class="req-date">{{ req.created_at?.split('T')[0] }}</p>
                        </div>
                        <p class="req-amount">{{ fmt(req.amount) }}</p>
                        <RequestBadge :status="req.status" />
                        <button v-if="req.status === 'pending'" class="cancel-btn" @click="cancel(req.id)">Cancel</button>
                    </div>
                    <div v-if="!requests.length" class="empty">No requests yet.</div>
                </div>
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

.info-bar {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 1rem 1.25rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 1.25rem;
}

.divider {
    width: 0.5px;
    height: 40px;
    background: var(--card-border);
}

.info-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.08em;
    color: var(--label);
    margin: 0 0 4px;
}

.info-value {
    font-size: 20px;
    font-weight: 800;
    color: var(--text);
    margin: 0;
}

.info-value.accent {
    color: var(--accent);
}

.success-box {
    background: #0d2a14;
    border: 0.5px solid #1a5c2a;
    border-radius: 10px;
    padding: 12px 16px;
    color: #4ade80;
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    margin-bottom: 1.25rem;
}

.error-box {
    background: var(--err-bg);
    border: 0.5px solid var(--err-border);
    border-radius: 10px;
    padding: 12px 14px;
    color: var(--err-txt);
    font-size: 13px;
    font-family: 'DM Mono', monospace;
    margin-bottom: 14px;
}

.card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
}

.card-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--text);
    margin: 0 0 1.25rem;
}

.field {
    margin-bottom: 14px;
}

.label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    display: block;
    margin-bottom: 6px;
}

.input {
    width: 100%;
    background: var(--input-bg);
    border: 0.5px solid var(--input-border);
    border-radius: 10px;
    padding: 11px 14px;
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

.input::placeholder {
    color: var(--placeholder);
}

.textarea {
    resize: vertical;
    min-height: 80px;
}

.btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    background: var(--accent);
    color: var(--accent-text);
    border: none;
    border-radius: 12px;
    padding: 13px;
    font-size: 15px;
    font-weight: 700;
    font-family: 'Syne', sans-serif;
    cursor: pointer;
    transition: background 0.15s;
    margin-top: 4px;
}

.btn:hover:not(:disabled) {
    background: var(--accent-hover);
}

.btn:disabled {
    background: var(--btn-dis-bg);
    color: var(--btn-dis-txt);
    cursor: not-allowed;
}

.hint {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
    text-align: center;
    margin: 10px 0 0;
}

.spinner {
    width: 14px;
    height: 14px;
    border: 2px solid var(--spinner-track);
    border-top-color: var(--accent-text);
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

.section-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 10px;
}

.requests-list {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    overflow: hidden;
}

.request-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 1.25rem;
    border-bottom: 0.5px solid var(--card-border);
    flex-wrap: wrap;
}

.request-row:last-child {
    border-bottom: none;
}

.req-info {
    flex: 1;
}

.req-reason {
    font-size: 13px;
    color: var(--text);
    margin: 0 0 2px;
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

.cancel-btn {
    background: none;
    border: 0.5px solid var(--danger);
    border-radius: 6px;
    padding: 4px 10px;
    color: var(--danger);
    font-size: 11px;
    font-family: 'DM Mono', monospace;
    cursor: pointer;
}

.empty {
    padding: 1.5rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>