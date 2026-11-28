export type Theme = 'light' | 'dark' | 'xuione'

const KEY = 'fpc_theme'

export function storedTheme(): Theme {
  const value = localStorage.getItem(KEY)
  if (value === 'light' || value === 'dark' || value === 'xuione') return value
  return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

export function applyTheme(theme: Theme): void {
  document.body.classList.toggle('dark-mode', theme === 'dark')
  document.body.classList.toggle('theme-xuione', theme === 'xuione')
  document.documentElement.style.colorScheme = theme === 'dark' ? 'dark' : 'light'
  localStorage.setItem(KEY, theme)
}
