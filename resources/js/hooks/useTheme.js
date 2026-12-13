import { useEffect, useState } from 'react'

export default function useTheme() {
  const [darkMode, setDarkMode] = useState(false)

  useEffect(() => {
    setDarkMode(document.documentElement.dataset.theme === 'dark')
  }, [])

  const toggleTheme = () => {
    const nextTheme = darkMode ? 'light' : 'dark'
    document.documentElement.dataset.theme = nextTheme
    try {
      window.localStorage.setItem('skillswap_theme', JSON.stringify(nextTheme))
    } catch (error) {
      console.warn('Unable to persist the selected theme.', error)
    }
    setDarkMode(!darkMode)
  }

  return { darkMode, toggleTheme }
}
