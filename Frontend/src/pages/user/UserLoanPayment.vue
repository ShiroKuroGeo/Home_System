<script setup lang="ts">
import { ref, computed } from 'vue'
import UserLayout from '../../components/UserLayout.vue'

const loanAmount = ref(3000)
const interestRate = ref(0.05)
const totalDue = computed(() => loanAmount.value * (1 + interestRate.value))
const paidSoFar = ref(500)
const remaining = computed(() => totalDue.value - paidSoFar.value)
const progress = computed(() => Math.round((paidSoFar.value / totalDue.value) * 100))

const payAmount = ref<number | null>(null)
const loading = ref(false)
const submitted = ref(false)
const error = ref('')

const paymentHistory = ref([
    { id: 1, amount: 300, date: '2025-03-10', remaining: 2850 },
    { id: 2, amount: 200, date: '2025-03-13', remaining: 2650 },
])

function fmt(n: number) { return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

function pay() {
    error.value = ''
    if (!payAmount.value || payAmount.value <= 0) { error.value = 'Enter a valid payment amount.'; return }
    if (payAmount.value > remaining.value) { error.value = `Amount exceeds remaining balance of ${fmt(remaining.value)}.`; return }

    loading.value = true
    setTimeout(() => {
        paidSoFar.value += payAmount.value!
        paymentHistory.value.unshift({ id: Date.now(), amount: payAmount.value!, date: new Date().toLocaleDateString('en-CA'), remaining: remaining.value })
        payAmount.value = null
        loading.value = false
        submitted.value = true
        setTimeout(() => submitted.value = false, 3000)
    }, 800)
}

function quickPay(amt: number) { payAmount.value = Math.min(amt, remaining.value) }
</script>

<template>
    <UserLayout>
        <div class="page">

            <div class="page-header">
                <h1 class="page-title">Loan Payment</h1>
                <p class="page-sub">Partial payments are allowed</p>
            </div>

            <!-- Loan Overview -->
            <div class="loan-overview">
                <div class="loan-row">
                    <div class="loan-stat">
                        <p class="l-label">LOAN AMOUNT</p>
                        <p class="l-val">{{ fmt(loanAmount) }}</p>
                    </div>
                    <div class="loan-stat">
                        <p class="l-label">INTEREST (5%)</p>
                        <p class="l-val">{{ fmt(loanAmount * interestRate) }}</p>
                    </div>
                    <div class="loan-stat">
                        <p class="l-label">TOTAL DUE</p>
                        <p class="l-val accent">{{ fmt(totalDue) }}</p>
                    </div>
                </div>

                <div class="progress-section">
                    <div class="progress-header">
                        <span class="prog-label">PAID: {{ fmt(paidSoFar) }}</span>
                        <span class="prog-pct">{{ progress }}%</span>
                        <span class="prog-label">REMAINING: {{ fmt(remaining) }}</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" :style="{ width: progress + '%' }" />
                    </div>
                </div>
            </div>

            <div v-if="submitted" class="success-box">Payment recorded successfully!</div>

            <!-- Payment Form -->
            <div class="card">
                <p class="card-title">Make a Payment</p>
                <div v-if="error" class="error-box">{{ error }}</div>

                <!-- Quick pay -->
                <p class="quick-label">QUICK AMOUNTS</p>
                <div class="quick-grid">
                    <button v-for="amt in [100, 200, 500, 1000]" :key="amt" class="quick-btn" @click="quickPay(amt)">{{ fmt(amt) }}</button>
                    <button class="quick-btn full" @click="quickPay(remaining)">Pay Full</button>
                </div>

                <div class="field">
                    <label class="label">CUSTOM AMOUNT (₱)</label>
                    <input v-model="payAmount" class="input" type="number" :placeholder="`Max ${fmt(remaining)}`" :max="remaining" min="1" />
                </div>

                <button class="btn" @click="pay" :disabled="loading || remaining <= 0">
                    <span v-if="loading" class="spinner" />
                    {{ remaining <= 0 ? 'Loan fully paid!' : loading ? 'Processing…' : 'Submit Payment' }} </button>
            </div>

            <!-- Payment History -->
            <div class="section">
                <p class="section-label">PAYMENT HISTORY</p>
                <div class="pay-list">
                    <div v-for="p in paymentHistory" :key="p.id" class="pay-row">
                        <div class="pay-info">
                            <p class="pay-date">{{ p.date }}</p>
                            <p class="pay-rem">Remaining after: {{ fmt(p.remaining) }}</p>
                        </div>
                        <p class="pay-amount">-{{ fmt(p.amount) }}</p>
                    </div>
                    <div v-if="!paymentHistory.length" class="empty">No payments yet.</div>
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
    letter-spacing: -0.03em;
}

.l-val.accent {
    color: var(--danger);
}

.progress-section {
    z-index: 100;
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
    transition: border-color 0.15s, color 0.15s;
}

.quick-btn:hover {
    border-color: var(--accent);
    color: var(--accent);
}

.quick-btn.full {
    background: var(--hover-bg);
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

.input::placeholder {
    color: var(--placeholder);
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
    padding: 2rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>