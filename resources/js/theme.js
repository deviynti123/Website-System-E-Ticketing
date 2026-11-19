const KEY = 'theme';
const mq = window.matchMedia('(prefers-color-scheme: dark)');

const getTheme = () => {
  try { return localStorage.getItem(KEY) || 'light'; } catch (e) { return 'light'; }
};
const isDark = (t) => t === 'dark' || (t === 'system' && mq.matches);

export function applyTheme(t = getTheme()) {
  document.documentElement.classList.toggle('dark', isDark(t));
  document.querySelectorAll('[data-theme-option]').forEach((b) => {
    b.setAttribute('aria-pressed', String(b.dataset.themeOption === t));
  });
}

export function setTheme(t) {
  try { localStorage.setItem(KEY, t); } catch (e) {}
  applyTheme(t);
}

mq.addEventListener('change', () => { if (getTheme() === 'system') applyTheme(); });

document.addEventListener('click', (e) => {
  const opt = e.target.closest('[data-theme-option]');
  if (opt) setTheme(opt.dataset.themeOption);
});

document.addEventListener('DOMContentLoaded', () => applyTheme());