<script setup lang="ts">
import { ref, computed } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import RequestBadge from '../../components/RequestBadge.vue'

const tomax = ref(10000)
const INTEREST_RATE = 0.05
const maxLoan = computed(() => tomax.value * 0.30)
const amount = ref<number | null>(null)
const reason = ref('')
const loading = ref(false)
const submitted = ref(false)
const error = ref('')

const totalPayment = computed(() => {
    if (!amount.value) return 0
    return amount.value * (1 + INTEREST_RATE)
})

const loanHistory = ref([
    { id: 1, amount: 2000, total: 2100, reason: 'Emergency', status: 'Completed', date: '2025-02-01' },
    { id: 2, amount: 1500, total: 1575, reason: 'School fees', status: 'Active', date: '2025-03-01' },
])

const hasActiveLoan = computed(() => loanHistory.value.some(l => l.status === 'Active' || l.status === 'Pending'))

function fmt(n: number) {
    return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 })
}

function submit() {
    error.value = ''
    if (hasActiveLoan.value) { error.value = 'You already have an active loan. Please pay it off first.'; return }
    if (!amount.value || amount.value <= 0) { error.value = 'Please enter a valid amount.'; return }
    if (amount.value > maxLoan.value) { error.value = `Maximum loan is ${fmt(maxLoan.value)} (30% of Tomax).`; return }
    if (!reason.value.trim()) { error.value = 'Please enter a reason for your loan.'; return }

    loading.value = true
    setTimeout(() => {
        loanHistory.value.unshift({
            id: Date.now(), amount: amount.value!, total: totalPayment.value,
            reason: reason.value, status: 'Pending', date: new Date().toLocaleDateString('en-CA')
        })
        amount.value = null; reason.value = ''
        loading.value = false; submitted.value = true
        setTimeout(() => submitted.value = false, 3000)
    }, 800)
}
</script>

<template>
    <UserLayout>
        <div class="page">

            <div class="page-header">
                <h1 class="page-title">Loan Request</h1>
                <p class="page-sub">Maximum loan is 30% of Tomax · Interest rate: 5%</p>
            </div>

            <div class="info-bar">
                <div class="info-item">
                    <p class="info-label">MAX LOAN</p>
                    <p class="info-value accent">{{ fmt(maxLoan) }}</p>
                </div>
                <div class="divider" />
                <div class="info-item">
                    <p class="info-label">INTEREST RATE</p>
                    <p class="info-value">5%</p>
                </div>
                <div class="divider" />
                <div class="info-item">
                    <p class="info-label">ACTIVE LOAN</p>
                    <p class="info-value" :style="{ color: hasActiveLoan ? 'var(--danger)' : 'var(--success)' }">
                        {{ hasActiveLoan ? 'YES' : 'NONE' }}
                    </p>
                </div>
            </div>

            <!-- Payment Preview -->
            <div v-if="amount && amount > 0" class="preview-card">
                <div class="preview-row">
                    <span class="preview-label">Loan Amount</span>
                    <span class="preview-val">{{ fmt(amount) }}</span>
                </div>
                <div class="preview-row">
                    <span class="preview-label">Interest (5%)</span>
                    <span class="preview-val">{{ fmt(amount * INTEREST_RATE) }}</span>
                </div>
                <div class="preview-row total">
                    <span class="preview-label">Total to Pay</span>
                    <span class="preview-val accent">{{ fmt(totalPayment) }}</span>
                </div>
            </div>

            <div v-if="submitted" class="success-box">Loan request submitted! Waiting for admin approval.</div>

            <div class="card">
                <p class="card-title">New Loan Request</p>
                <div v-if="error" class="error-box">{{ error }}</div>

                <div class="field">
                    <label class="label">LOAN AMOUNT (₱)</label>
                    <input v-model="amount" class="input" type="number" :placeholder="`Max ${fmt(maxLoan)}`" :max="maxLoan" min="1" :disabled="hasActiveLoan" />
                </div>

                <div class="field">
                    <label class="label">REASON</label>
                    <textarea v-model="reason" class="input textarea" placeholder="What is this loan for?" rows="3" :disabled="hasActiveLoan" />
                </div>

                <button class="btn" @click="submit" :disabled="loading || hasActiveLoan">
                    <span v-if="loading" class="spinner" />
                    {{ hasActiveLoan ? 'Active loan exists' : loading ? 'Submitting…' : 'Submit Loan Request' }}
                </button>

                <p class="hint">Only one active loan at a time · 7-day cooldown after full payment</p>
            </div>

            <div class="section">
                <p class="section-label">LOAN HISTORY</p>
                <div class="requests-list">
                    <div v-for="loan in loanHistory" :key="loan.id" class="request-row">
                        <div class="req-info">
                            <p class="req-reason">{{ loan.reason }}</p>
                            <p class="req-date">{{ loan.date }} · Total: {{ fmt(loan.total) }}</p>
                        </div>
                        <p class="req-amount">{{ fmt(loan.amount) }}</p>
                        <RequestBadge :status="loan.status" />
                    </div>
                </div>
            </div>

        </div>
    </UserLayout>
</template>

<style scoped>
.page {
    max-width: 640px;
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
    flex-wrap: wrap;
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
    font-size: 18px;
    font-weight: 800;
    color: var(--text);
    margin: 0;
}

.info-value.accent {
    color: var(--accent);
}

.preview-card {
    background: var(--card-bg);
    border: 0.5px solid var(--accent);
    border-radius: 14px;
    padding: 1rem 1.25rem;
    margin-bottom: 1.25rem;
}

.preview-row {
    display: flex;
    justify-content: space-between;
    padding: 5px 0;
    font-size: 13px;
}

.preview-row.total {
    border-top: 0.5px solid var(--card-border);
    margin-top: 6px;
    padding-top: 10px;
}

.preview-label {
    color: var(--text-muted);
    font-family: 'DM Mono', monospace;
    font-size: 12px;
}

.preview-val {
    font-weight: 700;
    color: var(--text);
}

.preview-val.accent {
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

.input:disabled {
    opacity: 0.4;
    cursor: not-allowed;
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
</style>