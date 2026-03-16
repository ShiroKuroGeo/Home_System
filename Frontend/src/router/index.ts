import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/hooks/useAuthStore'
import Login from '../pages/auth/Login.vue'
import Register from '../pages/auth/Register.vue'
import Dashboard from '../pages/Dashboard.vue'
import UserDashboard from '../pages/user/UserDashboard.vue'
import UserBudget from '../pages/user/UserBudget.vue'
import UserLoan from '../pages/user/UserLoan.vue'
import UserCashIn from '../pages/user/UserCashIn.vue'
import UserExpenses from '../pages/user/UserExpenses.vue'
import UserHistory from '../pages/user/UserHistory.vue'
import UserLoanPayment from '../pages/user/UserLoanPayment.vue'
import AdminDashboard from '../pages/admin/AdminDashboard.vue'
import AdminRequests from '../pages/admin/AdminRequests.vue'
import AdminLoans from '../pages/admin/AdminLoans.vue'
import AdminUsers from '../pages/admin/AdminUsers.vue'
import AdminTomax from '../pages/admin/AdminTomax.vue'

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', redirect: '/login' },
        { path: '/login', component: Login, meta: { guest: true } },
        { path: '/register', component: Register, meta: { guest: true } },
        { path: '/dashboard', component: Dashboard, meta: { requiresAuth: true } },
        { path: '/user/dashboard', component: UserDashboard, meta: { requiresAuth: true } },
        { path: '/user/budget', component: UserBudget, meta: { requiresAuth: true } },
        { path: '/user/loan', component: UserLoan, meta: { requiresAuth: true } },
        { path: '/user/cashin', component: UserCashIn, meta: { requiresAuth: true } },
        { path: '/user/expenses', component: UserExpenses, meta: { requiresAuth: true } },
        { path: '/user/history', component: UserHistory, meta: { requiresAuth: true } },
        { path: '/user/payment', component: UserLoanPayment, meta: { requiresAuth: true } },
        { path: '/admin/dashboard', component: AdminDashboard, meta: { requiresAuth: true } },
        { path: '/admin/requests', component: AdminRequests, meta: { requiresAuth: true } },
        { path: '/admin/loans', component: AdminLoans, meta: { requiresAuth: true } },
        { path: '/admin/users', component: AdminUsers, meta: { requiresAuth: true } },
        { path: '/admin/tomax', component: AdminTomax, meta: { requiresAuth: true } },
    ]
})
router.beforeEach((to) => {
    const auth = useAuthStore()
    if (to.meta.requiresAuth && !auth.isAuthenticated) return '/login'
    if (to.meta.guest && auth.isAuthenticated) return '/dashboard'
})

export default router