<script setup lang="ts">
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../hooks/useAuthStore'
import ThemeToggle from './ThemeToggle.vue'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const navItems = [
    { path: '/admin/dashboard', label: 'Dashboard', icon: '⌂' },
    { path: '/admin/requests', label: 'Requests', icon: '◉' },
    { path: '/admin/loans', label: 'Loans', icon: '◎' },
    { path: '/admin/users', label: 'Members', icon: '◈' },
    { path: '/admin/tomax', label: 'Tomax', icon: '₱' },
]

function logout() {
    auth.logout()
    router.push('/login')
}
</script>

<template>
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand">
                <span class="brand-icon">₱</span>
                <div>
                    <p class="brand-name">MoneyTrack</p>
                    <p class="brand-role">ADMIN PANEL</p>
                </div>
            </div>

            <nav class="nav">
                <RouterLink v-for="item in navItems" :key="item.path" :to="item.path" class="nav-item" :class="{ active: route.path === item.path }">
                    <span class="nav-icon">{{ item.icon }}</span>
                    <span class="nav-label">{{ item.label }}</span>
                </RouterLink>
            </nav>
        </div>

        <div class="sidebar-bottom">
            <ThemeToggle />
            <div class="user-info">
                <p class="user-name">{{ auth.username }}</p>
                <p class="user-role">FAMILY HEAD</p>
            </div>
            <button class="logout-btn" @click="logout" title="Logout">⏻</button>
        </div>
    </aside>
</template>

<style scoped>
.sidebar {
    width: 220px;
    min-height: 100vh;
    background: var(--sidebar-bg);
    border-right: 0.5px solid var(--sidebar-border);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 1.5rem 1rem;
    flex-shrink: 0;
    transition: background 0.25s;
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 2rem;
    padding: 0 0.5rem;
}

.brand-icon {
    width: 34px;
    height: 34px;
    background: var(--accent);
    color: var(--accent-text);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    font-weight: 800;
    flex-shrink: 0;
}

.brand-name {
    font-size: 14px;
    font-weight: 800;
    color: var(--text);
    letter-spacing: -0.03em;
    margin: 0;
    line-height: 1.2;
}

.brand-role {
    font-family: 'Rajdhani', sans-serif;
    font-size: 9px;
    letter-spacing: 0.12em;
    color: var(--accent);
    margin: 0;
}

.nav {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 10px;
    text-decoration: none;
    color: var(--text-muted);
    font-size: 13px;
    font-weight: 500;
    transition: background 0.15s, color 0.15s;
}

.nav-item:hover {
    background: var(--hover-bg);
    color: var(--text);
}

.nav-item.active {
    background: var(--hover-bg);
    color: var(--accent);
}

.nav-icon {
    font-size: 14px;
    width: 18px;
    text-align: center;
}

.sidebar-bottom {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 0.25rem;
}

.user-info {
    flex: 1;
    overflow: hidden;
}

.user-name {
    font-size: 13px;
    font-weight: 600;
    color: var(--text);
    margin: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.user-role {
    font-family: 'Rajdhani', sans-serif;
    font-size: 9px;
    letter-spacing: 0.1em;
    color: var(--text-muted);
    margin: 0;
}

.logout-btn {
    background: none;
    border: 0.5px solid var(--card-border);
    border-radius: 8px;
    width: 32px;
    height: 32px;
    color: var(--text-muted);
    cursor: pointer;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: border-color 0.15s, color 0.15s;
}

.logout-btn:hover {
    border-color: var(--danger);
    color: var(--danger);
}
</style>