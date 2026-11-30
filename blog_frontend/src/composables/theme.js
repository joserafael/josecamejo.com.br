import { reactive } from 'vue';

function getInitialTheme() {
  const saved = localStorage.getItem('blog_theme');
  if (saved === 'dark' || saved === 'light') return saved;
  if (typeof window !== 'undefined' && window.matchMedia?.('(prefers-color-scheme: dark)').matches) {
    return 'dark';
  }
  return 'light';
}

export const themeState = reactive({
  theme: getInitialTheme(),
});

export function applyTheme(theme) {
  themeState.theme = theme;
  localStorage.setItem('blog_theme', theme);
  document.documentElement.setAttribute('data-theme', theme);
}

export function toggleTheme() {
  applyTheme(themeState.theme === 'dark' ? 'light' : 'dark');
}

applyTheme(themeState.theme);
