import { ref, computed } from 'vue'

const theme = ref('light')

function applyTheme() {
  document.documentElement.setAttribute('data-theme', theme.value)
}

export function useTheme() {
  function initTheme() {
    const saved = localStorage.getItem('gosevia-theme')
    if (saved === 'light' || saved === 'dark') {
      theme.value = saved
    } else if (window.matchMedia?.('(prefers-color-scheme: dark)').matches) {
      theme.value = 'dark'
    }
    applyTheme()
  }

  function toggleTheme() {
    theme.value = theme.value === 'dark' ? 'light' : 'dark'
    localStorage.setItem('gosevia-theme', theme.value)
    applyTheme()
  }

  const isDark = computed(() => theme.value === 'dark')

  return { theme, isDark, initTheme, toggleTheme }
}
