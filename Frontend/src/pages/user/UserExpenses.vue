<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import api from '../../hooks/useApi'

const CATEGORIES = ['food', 'transport', 'load_data', 'shopping', 'bills', 'medicine', 'school', 'snacks', 'other']
const CAT_LABELS: Record<string, string> = { food: 'Food', transport: 'Transport', load_data: 'Load & Data', shopping: 'Shopping', bills: 'Bills', medicine: 'Medicine', school: 'School', snacks: 'Snacks', other: 'Other' }

const desc = ref('')
const amount = ref<number | null>(null)
const category = ref('food')
const date = ref(new Date().toISOString().split('T')[0])
const error = ref('')
const fetching = ref(true)
const loading = ref(false)
const editingId = ref<number | null>(null)
const expenses = ref<any[]>([])

const total = computed(() => expenses.value.reduce((s, e) => s + Number(e.amount), 0))
const byCategory = computed(() => {
    const map: Record<string, number> = {}
    expenses.value.forEach(e => { map[e.category] = (map[e.category] || 0) + Number(e.amount) })
    return Object.entries(map).sort((a, b) => b[1] - a[1])
})

function fmt(n: number) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

async function fetchExpenses() {
    fetching.value = true
    try {
        const res = await api.get('/expenses')
        expenses.value = res.data.expenses
    } catch {
        error.value = 'Failed to load expenses.'
    } finally {
        fetching.value = false
    }
}

async function save() {
    error.value = ''
    if (!desc.value.trim()) { error.value = 'Please enter a description.'; return }
    if (!amount.value || amount.value <= 0) { error.value = 'Please enter a valid amount.'; return }

    loading.value = true
    try {
        if (editingId.value) {
            await api.put(`/expenses/${editingId.value}`, { description: desc.value, amount: amount.value, category: category.value, date: date.value })
            editingId.value = null
        } else {
            await api.post('/expenses', { description: desc.value, amount: amount.value, category: category.value, date: date.value })
        }
        desc.value = ''; amount.value = null; category.value = 'food'; date.value = new Date().toISOString().split('T')[0]
        await fetchExpenses()
    } catch (e: any) {
        error.value = e.response?.data?.message || 'Failed to save expense.'
    } finally {
        loading.value = false
    }
}

async function remove(id: number) {
    try {
        await api.delete(`/expenses/${id}`)
        await fetchExpenses()
    } catch {
        error.value = 'Failed to delete expense.'
    }
}

function edit(e: any) {
    editingId.value = e.id; desc.value = e.description; amount.value = e.amount; category.value = e.category; date.value = e.date
}

function cancel() {
    editingId.value = null; desc.value = ''; amount.value = null; category.value = 'food'; date.value = new Date().toISOString().split('T')[0]; error.value = ''
}

onMounted(fetchExpenses)
</script>

<template>
    <UserLayout>
        <div class="page">
            <div class="page-header">
                <h1 class="page-title">Expenses</h1>
                <p class="page-sub">Track where your money goes</p>
            </div>

            <div class="summary-row">
                <div class="summary-card">
                    <p class="s-label">TOTAL SPENT</p>
                    <p class="s-val danger">{{ fmt(total) }}</p>
                </div>
                <div class="summary-card">
                    <p class="s-label">TRANSACTIONS</p>
                    <p class="s-val">{{ expenses.length }}</p>
                </div>
            </div>

            <div class="card" style="margin-bottom: 1.25rem;">
                <p class="card-title">By Category</p>
                <div class="cat-list">
                    <div v-for="[cat, total] in byCategory" :key="cat" class="cat-row">
                        <span class="cat-name">{{ CAT_LABELS[cat] ?? cat }}</span>
                        <span class="cat-amount">{{ fmt(total) }}</span>
                    </div>
                    <div v-if="!byCategory.length" class="empty">No expenses yet.</div>
                </div>
            </div>

            <div class="card">
                <p class="card-title">{{ editingId ? 'Edit Expense' : 'Add Expense' }}</p>
                <div v-if="error" class="error-box">{{ error }}</div>
                <div class="form-row">
                    <div class="field"><label class="label">DESCRIPTION</label><input v-model="desc" class="input" type="text" placeholder="e.g. Jollibee, Jeep fare…" /></div>
                    <div class="field"><label class="label">AMOUNT (₱)</label><input v-model="amount" class="input" type="number" placeholder="0.00" min="1" /></div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label class="label">CATEGORY</label>
                        <select v-model="category" class="input">
                            <option v-for="cat in CATEGORIES" :key="cat" :value="cat">{{ CAT_LABELS[cat] }}</option>
                        </select>
                    </div>
                    <div class="field"><label class="label">DATE</label><input v-model="date" class="input" type="date" /></div>
                </div>
                <div class="btn-row">
                    <button class="btn" @click="save" :disabled="loading">
                        <span v-if="loading" class="spinner" />
                        {{ editingId ? 'Update' : 'Add Expense' }}
                    </button>
                    <button v-if="editingId" class="btn-cancel" @click="cancel">Cancel</button>
                </div>
            </div>

            <div class="section">
                <p class="section-label">ALL EXPENSES</p>
                <div v-if="fetching" class="empty">Loading…</div>
                <div v-else class="expenses-list">
                    <div v-for="exp in expenses" :key="exp.id" class="expense-row">
                        <div class="exp-info">
                            <p class="exp-desc">{{ exp.description }}</p>
                            <p class="exp-meta">{{ exp.date }} · {{ CAT_LABELS[exp.category] ?? exp.category }}</p>
                        </div>
                        <p class="exp-amount">{{ fmt(exp.amount) }}</p>
                        <div class="exp-actions">
                            <button class="action-btn edit" @click="edit(exp)">✎</button>
                            <button class="action-btn del" @click="remove(exp.id)">✕</button>
                        </div>
                    </div>
                    <div v-if="!expenses.length" class="empty">No expenses recorded yet.</div>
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

.summary-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 1.25rem;
}

.summary-card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    padding: 1rem 1.25rem;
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
    color: var(--text);
    letter-spacing: -0.04em;
    margin: 0;
}

.s-val.danger {
    color: var(--danger);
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

.cat-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.cat-row {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    padding: 4px 0;
    border-bottom: 0.5px solid var(--card-border);
}

.cat-row:last-child {
    border-bottom: none;
}

.cat-name {
    color: var(--text-muted);
}

.cat-amount {
    font-family: 'DM Mono', monospace;
    font-weight: 500;
    color: var(--danger);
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

.form-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 12px;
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

.btn-row {
    display: flex;
    gap: 10px;
}

.btn {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: var(--accent);
    color: var(--accent-text);
    border: none;
    border-radius: 12px;
    padding: 12px;
    font-size: 14px;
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

.btn-cancel {
    background: none;
    border: 0.5px solid var(--card-border);
    border-radius: 12px;
    padding: 12px 20px;
    color: var(--text-muted);
    font-family: 'Syne', sans-serif;
    font-size: 14px;
    cursor: pointer;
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

.expenses-list {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 14px;
    overflow: hidden;
}

.expense-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 1.25rem;
    border-bottom: 0.5px solid var(--card-border);
}

.expense-row:last-child {
    border-bottom: none;
}

.exp-info {
    flex: 1;
}

.exp-desc {
    font-size: 13px;
    color: var(--text);
    margin: 0 0 2px;
}

.exp-meta {
    font-family: 'DM Mono', monospace;
    font-size: 11px;
    color: var(--text-muted);
    margin: 0;
}

.exp-amount {
    font-family: 'DM Mono', monospace;
    font-size: 13px;
    font-weight: 500;
    color: var(--danger);
}

.exp-actions {
    display: flex;
    gap: 6px;
}

.action-btn {
    background: none;
    border: 0.5px solid var(--card-border);
    border-radius: 6px;
    width: 28px;
    height: 28px;
    cursor: pointer;
    font-size: 12px;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: border-color 0.15s, color 0.15s;
}

.action-btn.edit:hover {
    border-color: var(--accent);
    color: var(--accent);
}

.action-btn.del:hover {
    border-color: var(--danger);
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