<script setup lang="ts">
import AdminSidebar from '../components/AdminSidebar.vue'
</script>

<template>
    <div class="layout">
        <AdminSidebar />
        <main class="main">
            <slot />
        </main>
    </div>
</template>

<style scoped>
.layout {
    display: flex;
    min-height: 100vh;
    background: var(--bg);
    font-family: 'Rajdhani', sans-serif;
}

.main {
    flex: 1;
    padding: 2rem;
    overflow-y: auto;
}
</style>