<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../../hooks/useAuthStore'
import api from '../../hooks/useApi'
import ThemeToggle from '../../components/ThemeToggle.vue'
import type { AuthResponse } from '../../types'

const router = useRouter()
const auth = useAuthStore()

const username = ref('')
const name = ref('')
const email = ref('')
const password = ref('')
const confirmPassword = ref('')
const error = ref('')
const loading = ref(false)
const showPassword = ref(false)

async function handleRegister() {
    error.value = ''
    if (password.value !== confirmPassword.value) { error.value = 'Passwords do not match.'; return }
    if (password.value.length < 6) { error.value = 'Password must be at least 6 characters.'; return }
    loading.value = true
    try {
        const res = await api.post<AuthResponse>('/auth/register', { name: name.value, email: email.value, username: username.value, password: password.value, password_confirmation: confirmPassword.value, role: 'member' })
        console.log(res)
        auth.login(res.data.token, res.data.user.username)
        router.push({ name: 'UserDashboard' })
    } catch (err: unknown) {
        const e = err as { response?: { data?: { message?: string } } }
        error.value = e.response?.data?.message || 'Registration failed. Try again.'
        console.log(err)
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <div class="page">
        <div class="topbar">
            <ThemeToggle />
        </div>

        <div class="card">
            <div class="brand">
                <span class="brand-icon">₱</span>
                <h1 class="brand-name">Create Account</h1>
                <p class="brand-sub">MONEYTRACK · SIGN UP</p>
            </div>

            <form @submit.prevent="handleRegister" class="form" novalidate>
                <div v-if="error" class="error-box">{{ error }}</div>

                <div class="field">
                    <label class="label">NAME</label>
                    <input v-model="name" class="input" type="text" placeholder="Enter your name" autocomplete="name" required />
                </div>

                <div class="field">
                    <label class="label">EMAIL</label>
                    <input v-model="email" class="input" type="email" placeholder="Enter an Email" autocomplete="email" required />
                </div>

                <div class="field">
                    <label class="label">USERNAME</label>
                    <input v-model="username" class="input" type="text" placeholder="Choose a username" autocomplete="username" required />
                </div>

                <div class="field">
                    <label class="label">PASSWORD</label>
                    <div class="input-wrap">
                        <input v-model="password" class="input" :type="showPassword ? 'text' : 'password'" placeholder="At least 6 characters" autocomplete="new-password" required />
                        <button type="button" class="toggle-pw" @click="showPassword = !showPassword">
                            {{ showPassword ? 'HIDE' : 'SHOW' }}
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label class="label">CONFIRM PASSWORD</label>
                    <input v-model="confirmPassword" class="input" :type="showPassword ? 'text' : 'password'" placeholder="Repeat your password" autocomplete="new-password" required />
                </div>

                <button class="btn" type="submit" :disabled="loading">
                    <span v-if="loading" class="spinner" />
                    <span>{{ loading ? 'Creating account…' : 'Create Account' }}</span>
                </button>
            </form>

            <p class="switch">
                Already have an account?
                <RouterLink to="/login" class="switch-link">Sign in</RouterLink>
            </p>
        </div>
    </div>
</template>

<style scoped>
.page {
    min-height: 100vh;
    background: var(--bg);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Syne', sans-serif;
    padding: 1rem;
    position: relative;
}

.topbar {
    position: absolute;
    top: 1.25rem;
    right: 1.25rem;
}

.card {
    background: var(--card-bg);
    border: 0.5px solid var(--card-border);
    border-radius: 20px;
    padding: 2.5rem 2rem;
    width: 100%;
    max-width: 400px;
    transition: background 0.25s, border-color 0.25s;
}

.brand {
    text-align: center;
    margin-bottom: 2rem;
}

.brand-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 52px;
    height: 52px;
    background: var(--accent);
    color: var(--accent-text);
    font-size: 22px;
    font-weight: 800;
    border-radius: 14px;
    margin-bottom: 12px;
}

.brand-name {
    font-size: 26px;
    font-weight: 800;
    color: var(--text);
    letter-spacing: -0.04em;
    margin: 0 0 4px;
}

.brand-sub {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.15em;
    color: var(--text-muted);
    margin: 0;
}

.form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.error-box {
    background: var(--err-bg);
    border: 0.5px solid var(--err-border);
    border-radius: 10px;
    padding: 12px 14px;
    color: var(--err-txt);
    font-size: 13px;
    font-family: 'DM Mono', monospace;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.label {
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    letter-spacing: 0.1em;
    color: var(--label);
}

.input-wrap {
    position: relative;
}

.input {
    width: 100%;
    background: var(--input-bg);
    border: 0.5px solid var(--input-border);
    border-radius: 10px;
    padding: 12px 14px;
    color: var(--text);
    font-size: 14px;
    font-family: 'Syne', sans-serif;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s, background 0.25s;
}

.input:focus {
    border-color: var(--input-focus);
}

.input::placeholder {
    color: var(--placeholder);
}

.toggle-pw {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--label);
    font-family: 'DM Mono', monospace;
    font-size: 10px;
    cursor: pointer;
    padding: 0;
}

.toggle-pw:hover {
    color: var(--accent);
}

.btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: var(--accent);
    color: var(--accent-text);
    border: none;
    border-radius: 12px;
    padding: 14px;
    font-size: 15px;
    font-weight: 700;
    font-family: 'Syne', sans-serif;
    cursor: pointer;
    transition: background 0.15s, transform 0.1s;
    margin-top: 4px;
}

.btn:hover {
    background: var(--accent-hover);
}

.btn:active {
    transform: scale(0.99);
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

.switch {
    text-align: center;
    font-size: 13px;
    color: var(--text-muted);
    margin-top: 1.5rem;
    margin-bottom: 0;
}

.switch-link {
    color: var(--accent);
    text-decoration: none;
    font-weight: 700;
}

.switch-link:hover {
    text-decoration: underline;
}
</style>