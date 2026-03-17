<script setup lang="ts">
defineProps<{ status: string }>()
</script>

<template>
    <span class="badge" :class="status.toLowerCase()">{{ status }}</span>
</template>

<style scoped>
.badge {
    display: inline-block;
    font-family: 'Rajdhani', sans-serif;
    font-size: 10px;
    letter-spacing: 0.08em;
    padding: 3px 10px;
    border-radius: 20px;
    font-weight: 500;
}

.pending {
    background: #2a2200;
    color: #f5c542;
    border: 0.5px solid #5a4a00;
}

.approved {
    background: #0d2a14;
    color: #4ade80;
    border: 0.5px solid #1a5c2a;
}

.rejected {
    background: #2a0d0d;
    color: #e05c5c;
    border: 0.5px solid #5a1a1a;
}

.cancelled {
    background: #1a1a1a;
    color: #888;
    border: 0.5px solid #333;
}

.active {
    background: #0d1f2a;
    color: #5cd4c9;
    border: 0.5px solid #1a4a5a;
}

.completed {
    background: #0d2a14;
    color: #4ade80;
    border: 0.5px solid #1a5c2a;
}
</style>