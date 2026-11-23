document.addEventListener('DOMContentLoaded', () => {
  const targets = document.querySelectorAll('[data-reveal]');
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const COUNT_MS = 1600; // kecepatan angka naik

  // stagger otomatis untuk anak langsung dari [data-stagger]
  document.querySelectorAll('[data-stagger]').forEach((group) => {
    const step = parseInt(group.dataset.stagger, 10) || 100;
    group.querySelectorAll(':scope > [data-reveal]').forEach((el, i) => {
      el.style.setProperty('--reveal-delay', `${i * step}ms`);
    });
  });

  // angka naik dari 0 (bisa diulang)
  const countUp = (el) => {
    const target = parseInt(el.dataset.count, 10);
    const suffix = el.dataset.suffix || '';
    if (Number.isNaN(target)) return;
    cancelAnimationFrame(el._raf);
    if (reduce) { el.textContent = target + suffix; return; }

    const start = performance.now();
    const tick = (now) => {
      const p = Math.min((now - start) / COUNT_MS, 1);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))) + suffix;
      if (p < 1) el._raf = requestAnimationFrame(tick);
    };
    el._raf = requestAnimationFrame(tick);
  };

  const resetCount = (el) => {
    cancelAnimationFrame(el._raf);
    el.textContent = '0' + (el.dataset.suffix || '');
  };

  const show = (el) => {
    if (el.classList.contains('is-visible')) return;
    el.classList.add('is-visible');
    el.querySelectorAll('[data-count]').forEach(countUp);
  };

  const hide = (el) => {
    if (!el.classList.contains('is-visible')) return;
    el.classList.remove('is-visible');
    el.querySelectorAll('[data-count]').forEach(resetCount);
  };

  if (!('IntersectionObserver' in window)) { targets.forEach(show); return; }

  // Muncul saat >= 15% terlihat, reset saat benar-benar keluar layar,
  // jadi animasinya main lagi setiap card masuk layar.
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.intersectionRatio >= 0.15) show(entry.target);
      else if (!entry.isIntersecting) hide(entry.target);
    });
  }, { threshold: [0, 0.15] });

  const start = () => {
    io.disconnect();
    targets.forEach((el) => io.observe(el));
  };
  start();

  // Kembali ke halaman lewat tombol Back (bfcache): ulangi animasi dari awal
  window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    targets.forEach(hide);
    void document.body.offsetHeight; // paksa browser menggambar ulang
    start();
  });
});