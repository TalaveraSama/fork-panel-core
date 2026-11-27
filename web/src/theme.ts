export type Theme = 'light' | 'dark'

const KEY = 'fpc_theme'

export function storedTheme(): Theme {
  const value = localStorage.getItem(KEY)
  if (value === 'light' || value === 'dark') return value
  return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

export function applyTheme(theme: Theme): void {
  document.body.classList.toggle('dark-mode', theme === 'dark')
  document.documentElement.style.colorScheme = theme
  localStorage.setItem(KEY, theme)
}
