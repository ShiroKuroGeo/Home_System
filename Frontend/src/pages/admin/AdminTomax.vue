<script setup lang="ts">
import { ref, computed } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'

const tomax = ref(10000)
const newAmount = ref<number | null>(null)
const reason = ref('')
const loading = ref(false)
const submitted = ref(false)
const error = ref('')

const maxBudget = computed(() => tomax.value * 0.10)
const maxLoan = computed(() => tomax.value * 0.30)
const maxEmerg = computed(() => tomax.value * 0.05)

const history = ref([
    { id: 1, oldVal: 8000, newVal: 10000, diff: 2000, reason: 'Family contribution', date: '2025-03-01', by: 'Admin' },
    { id: 2, oldVal: 10000, newVal: 8000, diff: -2000, reason: 'Budget approved x3', date: '2025-03-05', by: 'Admin' },
    { id: 3, oldVal: 8000, newVal: 10000, diff: 2000, reason: 'Cash in from members', date: '2025-03-10', by: 'Admin' },
])

function fmt(n: number) { return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

function update() {
    error.value = ''
    if (!newAmount.value || newAmount.value <= 0) { error.value = 'Please enter a valid Tomax amount.'; return }
    if (!reason.value.trim()) { error.value = 'Please enter a reason for this update.'; return }

    loading.value = true
    setTimeout(() => {
        const old = tomax.value
        history.value.unshift({
            id: Date.now(), oldVal: old, newVal: newAmount.value!,
            diff: newAmount.value! - old, reason: reason.value,
            date: new Date().toLocaleDateString('en-CA'), by: 'Admin'
        })
        tomax.value = newAmount.value!
        newAmount.value = null
        reason.value = ''
        loading.value = false
        submitted.value = true
        setTimeout(() => submitted.value = false, 3000)
    }, 700)
}

function quickAdd(amount: number) {
    newAmount.value = tomax.value + amount
}
</script>

<template>
    <AdminLayout>
        <div class="page">

            <div class="page-header">
                <div>
                    <h1 class="page-title">Tomax Control</h1>
                    <p class="page-sub">Total Maximum — the master fund of the system</p>
                </div>
            </div>

            <!-- Current Tomax -->
            <div class="tomax-hero">
                <p class="hero-label">CURRENT TOMAX</p>
                <p class="hero-val">{{ fmt(tomax) }}</p>
                <p class="hero-sub">All limits are calculated from this amount</p>
            </div>

            <!-- Limits Breakdown -->
            <div class="limits-grid">
                <div class="limit-card budget">
                    <p class="lc-label">BUDGET LIMIT</p>
                    <p class="lc-formula">Tomax × 10%</p>
                    <p class="lc-val">{{ fmt(maxBudget) }}</p>
                    <p class="lc-desc">Max per budget request</p>
                </div>
                <div class="limit-card loan">
                    <p class="lc-label">LOAN LIMIT</p>
                    <p class="lc-formula">Tomax × 30%</p>
                    <p class="lc-val">{{ fmt(maxLoan) }}</p>
                    <p class="lc-desc">Max per loan request</p>
                </div>
                <div class="limit-card emerg">
                    <p class="lc-label">EMERGENCY LIMIT</p>
                    <p class="lc-formula">Tomax × 5%</p>
                    <p class="lc-val">{{ fmt(maxEmerg) }}</p>
                    <p class="lc-desc">Max emergency request</p>
                </div>
            </div>

            <div v-if="submitted" class="success-box">Tomax updated successfully!</div>

            <!-- Update Form -->
            <div class="card">
                <p class="card-title">Update Tomax</p>
                <div v-if="error" class="error-box">{{ error }}</div>

                <p class="quick-label">QUICK ADJUST</p>
                <div class="quick-grid">
                    <button v-for="amt in [500, 1000, 2000, 5000]" :key="amt" class="quick-btn" @click="quickAdd(amt)">+{{ fmt(amt) }}</button>
                </div>

                <div class="field">
                    <label class="label">NEW TOMAX AMOUNT (₱)</label>
                    <input v-model="newAmount" class="input" type="number" :placeholder="`Current: ${fmt(tomax)}`" min="1" />
                </div>

                <div class="field">
                    <label class="label">REASON FOR UPDATE</label>
                    <textarea v-model="reason" class="input textarea" placeholder="e.g. Monthly contribution, cash deposit…" rows="2" />
                </div>

                <!-- Preview -->
                <div v-if="newAmount && newAmount > 0" class="preview">
                    <div class="preview-row">
                        <span class="prev-label">Current Tomax</span>
                        <span class="prev-val">{{ fmt(tomax) }}</span>
                    </div>
                    <div class="preview-row">
                        <span class="prev-label">New Tomax</span>
                        <span class="prev-val accent">{{ fmt(newAmount) }}</span>
                    </div>
                    <div class="preview-row">
                        <span class="prev-label">Difference</span>
                        <span class="prev-val" :style="{ color: newAmount - tomax >= 0 ? 'var(--success)' : 'var(--danger)' }">
                            {{ newAmount - tomax >= 0 ? '+' : '' }}{{ fmt(newAmount - tomax) }}
                        </span>
                    </div>
                </div>

                <button class="btn" @click="update" :disabled="loading">
                    <span v-if="loading" class="spinner" />
                    {{ loading ? 'Updating…' : 'Update Tomax' }}
                </button>
            </div>

            <!-- History -->
            <div class="section">
                <p class="section-label">TOMAX HISTORY</p>
                <div class="history-list">
                    <div v-for="h in history" :key="h.id" class="history-row">
                        <div class="h-info">
                            <p class="h-reason">{{ h.reason }}</p>
                            <p class="h-meta">{{ h.date }} · by {{ h.by }}</p>
                        </div>
                        <div class="h-vals">
                            <p class="h-old">{{ fmt(h.oldVal) }}</p>
                            <span class="h-arrow">→</span>
                            <p class="h-new">{{ fmt(h.newVal) }}</p>
                        </div>
                        <p class="h-diff" :style="{ color: h.diff >= 0 ? 'var(--success)' : 'var(--danger)' }">
                            {{ h.diff >= 0 ? '+' : '' }}{{ fmt(h.diff) }}
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </AdminLayout>
</template>

<style scoped>
.page {
    max-width: 700px;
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

.tomax-hero {
    background: var(--card-bg);
    border: 1px solid var(--accent);
    border-radius: 20px;
    padding: 2rem;
    text-align: center;
    margin-bottom: 1.25rem;
}

.hero-label {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    letter-spacing: 0.15em;
    color: var(--accent);
    margin: 0 0 8px;
}

.hero-val {
    font-size: 48px;
    font-weight: 800;
    color: var(--accent);
    letter-spacing: -0.04em;
    margin: 0 0 6px;
}

.hero-sub {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}

.limits-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 1.25rem;
}

.limit-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 1rem 1.25rem;
}

.limit-card.budget {
    border-color: var(--accent);
}

.limit-card.loan {
    border-color: #5cd4c9;
}

.limit-card.emerg {
    border-color: #f5c542;
}

.lc-label {
    font-family: 'DM Mono', monospace;
    font-size: 9px;
    letter-spacing: 0.1em;
    color: var(--label);
    margin: 0 0 4px;
}

.lc-formula {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
    margin: 0 0 6px;
}

.lc-val {
    font-size: 18px;
    font-weight: 800;
    color: var(--text);
    letter-spacing: -0.03em;
    margin: 0 0 2px;
}

.limit-card.budget .lc-val {
    color: var(--accent);
}

.limit-card.loan .lc-val {
    color: #5cd4c9;
}

.limit-card.emerg .lc-val {
    color: #f5c542;
}

.lc-desc {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    color: var(--text-muted);
    margin: 0;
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
    font-size: 11px;
    color: var(--success);
    cursor: pointer;
    transition: border-color 0.15s;
}

.quick-btn:hover {
    border-color: var(--success);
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
    resize: none;
}

.preview {
    background: var(--hover-bg);
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 14px;
}

.preview-row {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    font-size: 13px;
}

.prev-label {
    color: var(--text-muted);
    font-family: 'DM Mono', monospace;
    font-size: 12px;
}

.prev-val {
    font-weight: 700;
    color: var(--text);
    font-family: 'DM Mono', monospace;
}

.prev-val.accent {
    color: var(--accent);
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

.history-list {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    overflow: hidden;
}

.history-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 1.25rem;
    border-bottom: 0.5px solid var(--card-border);
}

.history-row:last-child {
    border-bottom: none;
}

.h-info {
    flex: 1;
}

.h-reason {
    font-size: 13px;
    color: var(--text);
    margin: 0 0 2px;
}

.h-meta {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}

.h-vals {
    display: flex;
    align-items: center;
    gap: 6px;
}

.h-old {
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
    margin: 0;
}

.h-arrow {
    color: var(--text-muted);
    font-size: 12px;
}

.h-new {
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    font-weight: 500;
    color: var(--text);
    margin: 0;
}

.h-diff {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    font-weight: 700;
    min-width: 70px;
    text-align: right;
}
</style>