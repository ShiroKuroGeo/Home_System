<script setup lang="ts">
import { ref, computed } from 'vue'
import UserLayout from '../../components/UserLayout.vue'

const CATEGORIES = ['Food', 'Transport', 'Load & Data', 'Shopping', 'Bills', 'Medicine', 'School', 'Snacks', 'Other']

const desc = ref('')
const amount = ref<number | null>(null)
const category = ref('Food')
const date = ref(new Date().toLocaleDateString('en-CA'))
const error = ref('')
const editingId = ref<number | null>(null)

const expenses = ref([
    { id: 1, desc: 'Jollibee', amount: 180, category: 'Food', date: '2025-03-15' },
    { id: 2, desc: 'Jeep fare', amount: 30, category: 'Transport', date: '2025-03-15' },
    { id: 3, desc: 'Globe load', amount: 50, category: 'Load & Data', date: '2025-03-14' },
    { id: 4, desc: 'Biogesic', amount: 45, category: 'Medicine', date: '2025-03-13' },
    { id: 5, desc: 'School supplies', amount: 120, category: 'School', date: '2025-03-12' },
])

const total = computed(() => expenses.value.reduce((s, e) => s + e.amount, 0))

const byCategory = computed(() => {
    const map: Record<string, number> = {}
    expenses.value.forEach(e => { map[e.category] = (map[e.category] || 0) + e.amount })
    return Object.entries(map).sort((a, b) => b[1] - a[1])
})

function fmt(n: number) { return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }

function save() {
    error.value = ''
    if (!desc.value.trim()) { error.value = 'Please enter a description.'; return }
    if (!amount.value || amount.value <= 0) { error.value = 'Please enter a valid amount.'; return }

    if (editingId.value !== null) {
        const idx = expenses.value.findIndex(e => e.id === editingId.value)
        if (idx > -1) expenses.value[idx] = { id: editingId.value, desc: desc.value, amount: amount.value, category: category.value, date: date.value }
        editingId.value = null
    } else {
        expenses.value.unshift({ id: Date.now(), desc: desc.value, amount: amount.value, category: category.value, date: date.value })
    }
    desc.value = ''; amount.value = null; category.value = 'Food'; date.value = new Date().toLocaleDateString('en-CA')
}

function edit(e: typeof expenses.value[0]) {
    editingId.value = e.id; desc.value = e.desc; amount.value = e.amount; category.value = e.category; date.value = e.date
}

function remove(id: number) {
    expenses.value = expenses.value.filter(e => e.id !== id)
    if (editingId.value === id) { editingId.value = null; desc.value = ''; amount.value = null }
}

function cancel() {
    editingId.value = null; desc.value = ''; amount.value = null; category.value = 'Food'; date.value = new Date().toLocaleDateString('en-CA'); error.value = ''
}
</script>

<template>
    <UserLayout>
        <div class="page">

            <div class="page-header">
                <h1 class="page-title">Expenses</h1>
                <p class="page-sub">Track where your money goes</p>
            </div>

            <!-- Summary -->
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

            <!-- By Category -->
            <div class="card" style="margin-bottom: 1.25rem;">
                <p class="card-title">By Category</p>
                <div class="cat-list">
                    <div v-for="[cat, total] in byCategory" :key="cat" class="cat-row">
                        <span class="cat-name">{{ cat }}</span>
                        <span class="cat-amount">{{ fmt(total) }}</span>
                    </div>
                </div>
            </div>

            <!-- Add/Edit Form -->
            <div class="card">
                <p class="card-title">{{ editingId ? 'Edit Expense' : 'Add Expense' }}</p>
                <div v-if="error" class="error-box">{{ error }}</div>

                <div class="form-row">
                    <div class="field">
                        <label class="label">DESCRIPTION</label>
                        <input v-model="desc" class="input" type="text" placeholder="e.g. Jollibee, Jeep fare…" />
                    </div>
                    <div class="field">
                        <label class="label">AMOUNT (₱)</label>
                        <input v-model="amount" class="input" type="number" placeholder="0.00" min="1" />
                    </div>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label class="label">CATEGORY</label>
                        <select v-model="category" class="input">
                            <option v-for="cat in CATEGORIES" :key="cat">{{ cat }}</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label">DATE</label>
                        <input v-model="date" class="input" type="date" />
                    </div>
                </div>

                <div class="btn-row">
                    <button class="btn" @click="save">{{ editingId ? 'Update' : 'Add Expense' }}</button>
                    <button v-if="editingId" class="btn-cancel" @click="cancel">Cancel</button>
                </div>
            </div>

            <!-- Expense List -->
            <div class="section">
                <p class="section-label">ALL EXPENSES</p>
                <div class="expenses-list">
                    <div v-for="exp in expenses" :key="exp.id" class="expense-row">
                        <div class="exp-info">
                            <p class="exp-desc">{{ exp.desc }}</p>
                            <p class="exp-meta">{{ exp.date }} · {{ exp.category }}</p>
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
    max-width: 700px;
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

.input::placeholder {
    color: var(--placeholder);
}

.btn-row {
    display: flex;
    gap: 10px;
}

.btn {
    flex: 1;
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

.btn:hover {
    background: var(--accent-hover);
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
    padding: 2rem;
    text-align: center;
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    color: var(--text-muted);
}
</style>