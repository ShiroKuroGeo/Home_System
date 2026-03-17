<script setup lang="ts">
import { RouterView } from 'vue-router'
import { useThemeStore } from './hooks/useThemeStore'

const theme = useThemeStore()
</script>

<template>
    <div :class="theme.isDark ? 'dark' : 'light'" class="app-root">
        <RouterView />
    </div>
</template>

<style>
/* @import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap'); */
@import url('https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;600;700&family=Fira+Code:wght@400;500&display=swap');

*,
*::before,
*::after {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

.dark {
    --bg: #080808;
    --card-bg: #101010;
    --card-border: #1e1e1e;
    --text: #f0ede6;
    --text-muted: #3a3a3a;
    --label: #444;
    --input-bg: #0a0a0a;
    --input-border: #222;
    --input-focus: #c9f567;
    --placeholder: #333;
    --accent: #c9f567;
    --accent-text: #080808;
    --accent-hover: #d8ff7a;
    --btn-dis-bg: #1e1e1e;
    --btn-dis-txt: #444;
    --err-bg: #150e0e;
    --err-border: #3d1515;
    --err-txt: #e05c5c;
    --toggle-bg: #1a1a1a;
    --toggle-border: #2a2a2a;
    --spinner-track: #333;
    --sidebar-bg: #0d0d0d;
    --sidebar-border: #1a1a1a;
    --hover-bg: #181818;
    --success: #4ade80;
    --danger: #e05c5c;
}

.light {
    --bg: #f4f3ef;
    --card-bg: #ffffff;
    --card-border: #e0ddd6;
    --text: #111111;
    --text-muted: #999;
    --label: #888;
    --input-bg: #f9f8f5;
    --input-border: #ddd;
    --input-focus: #5a8a00;
    --placeholder: #bbb;
    --accent: #7ab800;
    --accent-text: #ffffff;
    --accent-hover: #8fd100;
    --btn-dis-bg: #e8e8e8;
    --btn-dis-txt: #aaa;
    --err-bg: #fff5f5;
    --err-border: #fcc;
    --err-txt: #c0392b;
    --toggle-bg: #eeede9;
    --toggle-border: #ddd;
    --spinner-track: #ccc;
    --sidebar-bg: #eeecea;
    --sidebar-border: #ddd;
    --hover-bg: #f0ede8;
    --success: #2d8a4e;
    --danger: #c0392b;
}

.app-root {
    min-height: 100vh;
    background: var(--bg);
    transition: background 0.25s;
}
</style>