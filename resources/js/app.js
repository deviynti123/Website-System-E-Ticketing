import './sidebar.js';
import './theme.js';
import 'aos/dist/aos.css';
import './sidebar-dropdown';
import { initReveal } from './reveal.js';

// Animasi muncul saat scroll, aktif juga saat scroll ke atas (lihat reveal.js)
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initReveal({ duration: 800 }));
} else {
  initReveal({ duration: 800 });
}

// ---------- Angka naik dari 0 (mandiri, tidak bergantung AOS) ----------
const COUNT_MS = 1000; // naikkan = lebih pelan

function initCounters() {
  const els = document.querySelectorAll('[data-count]');
  if (!els.length) return;

  const suffixOf = (el) => el.dataset.suffix || '';

  const reset = (el) => {
    clearTimeout(el._timer);
    cancelAnimationFrame(el._raf);
    el.textContent = '0' + suffixOf(el);
  };

  const run = (el) => {
    const target = parseInt(el.dataset.count, 10);
    if (Number.isNaN(target)) return;

    // tunggu sesuai delay card + sedikit waktu supaya card sudah mulai tampak
    const card = el.closest('[data-aos-delay]');
    const delay = (card ? parseInt(card.dataset.aosDelay, 10) : 0) + 400;

    reset(el);
    el._timer = setTimeout(() => {
      const start = performance.now();
      const tick = (now) => {
        const p = Math.min((now - start) / COUNT_MS, 1);
        el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))) + suffixOf(el);
        if (p < 1) el._raf = requestAnimationFrame(tick);
      };
      el._raf = requestAnimationFrame(tick);
    }, delay);
  };

  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) run(entry.target);
      else reset(entry.target);
    });
  }, { threshold: 0.6 });

  els.forEach((el) => { reset(el); io.observe(el); });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initCounters);
} else {
  initCounters();
}