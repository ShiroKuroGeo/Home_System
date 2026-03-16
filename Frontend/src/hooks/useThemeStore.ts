import { defineStore } from 'pinia'
import { ref, watch } from 'vue'

export const useThemeStore = defineStore('theme', () => {
    const isDark = ref(localStorage.getItem('theme') !== 'light')

    function toggle() {
        isDark.value = !isDark.value
        localStorage.setItem('theme', isDark.value ? 'dark' : 'light')
    }

    watch(isDark, (val) => {
        document.body.classList.toggle('dark', val)
        document.body.classList.toggle('light', !val)
    }, { immediate: true })

    return { isDark, toggle }
})