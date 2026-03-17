<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import api from '../../hooks/useApi'

const loan = ref<any>(null)
const payments = ref<any[]>([])
const fetching = ref(true)
const loading = ref(false)
const submitted = ref(false)
const error = ref('')
const payAmount = ref<number | null>(null)
const note = ref('')

const remaining = computed(() => Number(loan.value?.remaining_balance ?? 0))
const totalDue = computed(() => Number(loan.value?.total_due ?? 0))
const totalPaid = computed(() => Number(loan.value?.total_paid ?? 0))
const progress = computed(() => totalDue.value > 0 ? Math.round((totalPaid.value / totalDue.value) * 100) : 0)

function fmt(n: number) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

async function fetchLoan() {
    fetching.value = true
    error.value = ''
    try {
        const res = await api.get('/loans/active')
        loan.value = res.data
        const pmtRes = await api.get(`/loans/${loan.value.id}/payments`)
        payments.value = pmtRes.data
    } catch (e: any) {
        if (e.response?.status === 404) {
            error.value = 'No active loan found.'
        } else {
            error.value = 'Failed to load loan.'
        }
    } finally {
        fetching.value = false
    }
}

async function pay() {
    error.value = ''
    if (!payAmount.value || payAmount.value <= 0) { error.value = 'Enter a valid payment amount.'; return }
    if (payAmount.value > remaining.value) { error.value = `Amount exceeds remaining balance of ${fmt(remaining.value)}.`; return }

    loading.value = true
    try {
        await api.post(`/loans/${loan.value.id}/payments`, { amount: payAmount.value, note: note.value })
        payAmount.value = null
        note.value = ''
        submitted.value = true
        setTimeout(() => submitted.value = false, 3000)
        await fetchLoan()
    } catch (e: any) {
        error.value = e.response?.data?.message || 'Payment failed.'
    } finally {
        loading.value = false
    }
}

function quickPay(amt: number) { payAmount.value = Math.min(amt, remaining.value) }

onMounted(fetchLoan)
</script>

<template>
    <UserLayout>
        <div class="page">
            <div class="page-header">
                <h1 class="page-title">Loan Payment</h1>
                <p class="page-sub">Partial payments are allowed</p>
            </div>

            <div v-if="fetching" class="loading">Loading loan…</div>
            <div v-else-if="!loan" class="error-box">{{ error }}</div>

            <template v-else>
                <div class="loan-overview">
                    <div class="loan-row">
                        <div class="loan-stat">
                            <p class="l-label">LOAN AMOUNT</p>
                            <p class="l-val">{{ fmt(loan.amount) }}</p>
                        </div>
                        <div class="loan-stat">
                            <p class="l-label">INTEREST ({{ loan.interest_rate }}%)</p>
                            <p class="l-val">{{ fmt(loan.interest_amount) }}</p>
                        </div>
                        <div class="loan-stat">
                            <p class="l-label">TOTAL DUE</p>
                            <p class="l-val accent">{{ fmt(totalDue) }}</p>
                        </div>
                    </div>
                    <div class="progress-section">
                        <div class="progress-header">
                            <span class="prog-label">PAID: {{ fmt(totalPaid) }}</span>
                            <span class="prog-pct">{{ progress }}%</span>
                            <span class="prog-label">REMAINING: {{ fmt(remaining) }}</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" :style="{ width: progress + '%' }" />
                        </div>
                    </div>
                </div>

                <div v-if="submitted" class="success-box">Payment recorded successfully!</div>
                <div v-if="error" class="error-box">{{ error }}</div>

                <div class="card" v-if="remaining > 0">
                    <p class="card-title">Make a Payment</p>
                    <p class="quick-label">QUICK AMOUNTS</p>
                    <div class="quick-grid">
                        <button v-for="amt in [100, 200, 500, 1000]" :key="amt" class="quick-btn" @click="quickPay(amt)">{{ fmt(amt) }}</button>
                        <button class="quick-btn full" @click="quickPay(remaining)">Pay Full</button>
                    </div>
                    <div class="field">
                        <label class="label">CUSTOM AMOUNT (₱)</label>
                        <input v-model="payAmount" class="input" type="number" :placeholder="`Max ${fmt(remaining)}`" :max="remaining" min="1" />
                    </div>
                    <div class="field">
                        <label class="label">NOTE (optional)</label>
                        <input v-model="note" class="input" type="text" placeholder="e.g. Partial payment" />
                    </div>
                    <button class="btn" @click="pay" :disabled="loading">
                        <span v-if="loading" class="spinner" />
                        {{ loading ? 'Processing…' : 'Submit Payment' }}
                    </button>
                </div>

                <div v-else class="fully-paid">Loan fully paid! 🎉</div>

                <div class="section">
                    <p class="section-label">PAYMENT HISTORY</p>
                    <div class="pay-list">
                        <div v-for="p in payments" :key="p.id" class="pay-row">
                            <div class="pay-info">
                                <p class="pay-date">{{ p.created_at?.split('T')[0] }}</p>
                                <p class="pay-rem">{{ p.note || 'Payment' }} · Remaining after: {{ fmt(p.remaining_after) }}</p>
                            </div>
                            <p class="pay-amount">-{{ fmt(p.amount) }}</p>
                        </div>
                        <div v-if="!payments.length" class="empty">No payments yet.</div>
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

.loan-overview {
    background: var(--card-bg);
    border: 0.5px solid var(--danger);
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.25rem;
}

.loan-row {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.l-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.08em;
    color: var(--label);
    margin: 0 0 4px;
}

.l-val {
    font-size: 18px;
    font-weight: 800;
    color: var(--text);
    margin: 0;
}

.l-val.accent {
    color: var(--danger);
}

.progress-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.prog-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
}

.prog-pct {
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    font-weight: 500;
    color: var(--accent);
}

.progress-bar {
    height: 6px;
    background: var(--input-bg);
    border-radius: 3px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: var(--accent);
    border-radius: 3px;
    transition: width 0.5s ease;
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
    margin: 0 0 1rem;
}

.quick-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 8px;
}

.quick-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    margin-bottom: 1.25rem;
}

.quick-btn {
    background: var(--input-bg);
    border: 0.5px solid var(--input-border);
    border-radius: 8px;
    padding: 9px 4px;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text);
    cursor: pointer;
    transition: border-color 0.15s;
}

.quick-btn:hover {
    border-color: var(--accent);
    color: var(--accent);
}

.quick-btn.full {
    border-color: var(--danger);
    color: var(--danger);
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
}

.btn:hover:not(:disabled) {
    background: var(--accent-hover);
}

.btn:disabled {
    background: var(--btn-dis-bg);
    color: var(--btn-dis-txt);
    cursor: not-allowed;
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

.fully-paid {
    background: #0d2a14;
    border: 0.5px solid #1a5c2a;
    border-radius: 14px;
    padding: 1.5rem;
    text-align: center;
    color: #4ade80;
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 1.5rem;
}

.section-label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 10px;
}

.pay-list {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    overflow: hidden;
}

.pay-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 1.25rem;
    border-bottom: 0.5px solid var(--card-border);
}

.pay-row:last-child {
    border-bottom: none;
}

.pay-date {
    font-size: 13px;
    color: var(--text);
    margin: 0 0 2px;
}

.pay-rem {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}

.pay-amount {
    font-family: 'DM Mono', monospace;
    font-size: 14px;
    font-weight: 700;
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