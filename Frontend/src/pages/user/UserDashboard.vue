<script setup lang="ts">
import { ref, computed } from 'vue'
import UserLayout from '../../components/UserLayout.vue'
import StatCard from '../../components/StatCard.vue'
import TransactionItem from '../../components/TransactionItem.vue'
import { useAuthStore } from '../../hooks/useAuthStore'

const auth = useAuthStore()

// Mock data — replace with API calls later
const balance = ref(3200)
const loanRemaining = ref(1500)
const totalCashIn = ref(5000)
const tomax = ref(10000)

const maxBudget = computed(() => tomax.value * 0.10)
const maxLoan = computed(() => tomax.value * 0.30)

function fmt(n: number) {
  return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2 })
}

const recentTransactions = ref([
  { type: 'in'  as const, description: 'Budget Approved',  amount: 1000, date: '2025-03-15', category: 'Budget' },
  { type: 'out' as const, description: 'Food Expense',     amount: 200,  date: '2025-03-15', category: 'Food' },
  { type: 'in'  as const, description: 'Cash In',          amount: 500,  date: '2025-03-14', category: 'Cash In' },
  { type: 'out' as const, description: 'Transport',        amount: 100,  date: '2025-03-14', category: 'Transport' },
  { type: 'out' as const, description: 'Loan Payment',     amount: 300,  date: '2025-03-13', category: 'Loan' },
])
</script>

<template>
  <UserLayout>
    <div class="page">

      <div class="page-header">
        <div>
          <h1 class="page-title">Dashboard</h1>
          <p class="page-sub">Welcome back, {{ auth.username }}</p>
        </div>
      </div>

      <!-- Stats -->
      <div class="stats-grid">
        <StatCard label="MY BALANCE"       :value="fmt(balance)"       accent />
        <StatCard label="LOAN REMAINING"   :value="fmt(loanRemaining)"  danger />
        <StatCard label="TOTAL CASH IN"    :value="fmt(totalCashIn)"    success />
        <StatCard label="MAX BUDGET REQ"   :value="fmt(maxBudget)"      :sub="`10% of Tomax`" />
      </div>

      <!-- Quick Actions -->
      <div class="section">
        <p class="section-label">QUICK ACTIONS</p>
        <div class="actions-grid">
          <RouterLink to="/user/budget" class="action-card">
            <span class="action-icon">₱</span>
            <span class="action-label">Request Budget</span>
            <span class="action-limit">Max {{ fmt(maxBudget) }}</span>
          </RouterLink>
          <RouterLink to="/user/loan" class="action-card">
            <span class="action-icon">◎</span>
            <span class="action-label">Request Loan</span>
            <span class="action-limit">Max {{ fmt(maxLoan) }}</span>
          </RouterLink>
          <RouterLink to="/user/cashin" class="action-card">
            <span class="action-icon">↓</span>
            <span class="action-label">Cash In</span>
            <span class="action-limit">Fixed amounts</span>
          </RouterLink>
          <RouterLink to="/user/expenses" class="action-card">
            <span class="action-icon">◈</span>
            <span class="action-label">Add Expense</span>
            <span class="action-limit">Track spending</span>
          </RouterLink>
        </div>
      </div>

      <!-- Loan Status -->
      <div v-if="loanRemaining > 0" class="section">
        <p class="section-label">ACTIVE LOAN</p>
        <div class="loan-card">
          <div class="loan-info">
            <p class="loan-label">Remaining Balance</p>
            <p class="loan-amount">{{ fmt(loanRemaining) }}</p>
          </div>
          <RouterLink to="/user/payment" class="pay-btn">Pay Now</RouterLink>
        </div>
      </div>

      <!-- Recent Transactions -->
      <div class="section">
        <div class="section-header">
          <p class="section-label">RECENT TRANSACTIONS</p>
          <RouterLink to="/user/history" class="see-all">See all →</RouterLink>
        </div>
        <div class="txn-card">
          <TransactionItem
            v-for="(txn, i) in recentTransactions"
            :key="i"
            :type="txn.type"
            :description="txn.description"
            :amount="txn.amount"
            :date="txn.date"
            :category="txn.category"
          />
        </div>
      </div>

    </div>
  </UserLayout>
</template>

<style scoped>
.page { width: 100%; }
.page-header { margin-bottom: 1.5rem; }
.page-title { font-size: 24px; font-weight: 800; color: var(--text); letter-spacing: -0.04em; margin: 0 0 2px; }
.page-sub { font-family: 'DM Mono', monospace; font-size: 12px; color: var(--text-muted); margin: 0; }

.stats-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 1.5rem; }

.section { margin-bottom: 1.5rem; }
.section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.section-label { font-family: 'DM Mono', monospace; font-size: 10px; letter-spacing: 0.1em; color: var(--label); margin: 0 0 10px; }
.see-all { font-family: 'DM Mono', monospace; font-size: 11px; color: var(--accent); text-decoration: none; }

.actions-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.action-card {
  background: var(--card-bg); border: 0.5px solid var(--card-border);
  border-radius: 14px; padding: 1.25rem 1rem;
  display: flex; flex-direction: column; gap: 4px;
  text-decoration: none; transition: border-color 0.15s, background 0.15s;
}
.action-card:hover { border-color: var(--accent); background: var(--hover-bg); }
.action-icon { font-size: 20px; color: var(--accent); margin-bottom: 4px; }
.action-label { font-size: 14px; font-weight: 700; color: var(--text); }
.action-limit { font-family: 'DM Mono', monospace; font-size: 11px; color: var(--text-muted); }

.loan-card {
  background: var(--card-bg); border: 0.5px solid var(--danger);
  border-radius: 14px; padding: 1rem 1.25rem;
  display: flex; align-items: center; justify-content: space-between;
}
.loan-label { font-family: 'DM Mono', monospace; font-size: 10px; letter-spacing: 0.08em; color: var(--text-muted); margin: 0 0 4px; }
.loan-amount { font-size: 20px; font-weight: 800; color: var(--danger); letter-spacing: -0.04em; margin: 0; }
.pay-btn {
  background: var(--danger); color: #fff; border: none;
  border-radius: 10px; padding: 10px 20px;
  font-size: 13px; font-weight: 700; font-family: 'Syne', sans-serif;
  cursor: pointer; text-decoration: none; transition: opacity 0.15s;
}
.pay-btn:hover { opacity: 0.85; }

.txn-card {
  background: var(--card-bg); border: 0.5px solid var(--card-border);
  border-radius: 14px; padding: 0.25rem 1.25rem;
}
</style>