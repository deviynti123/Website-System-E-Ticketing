document.addEventListener('DOMContentLoaded', () => {
  const groups = [...document.querySelectorAll('aside details.group')];
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const opts = { duration: 300, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' };

  // nomor urut untuk efek bergantian
  groups.forEach((d) =>
    d.querySelectorAll('.sb-sub a').forEach((a, i) => a.style.setProperty('--i', i))
  );

  const isOpen = (d) => d.open && !d.classList.contains('is-closing');

  const open = (d) => {
    const sub = d.querySelector('.sb-sub');
    d.classList.remove('is-closing');
    d._anim?.cancel();
    d.open = true;
    if (reduce || !sub) return;

    const h = sub.offsetHeight;
    sub.style.overflow = 'hidden';
    d._anim = sub.animate({ height: ['0px', `${h}px`], opacity: [0, 1] }, opts);
    d._anim.onfinish = () => { sub.style.overflow = ''; };
  };

  const close = (d) => {
    const sub = d.querySelector('.sb-sub');
    if (reduce || !sub) { d.open = false; return; }

    d.classList.add('is-closing');
    d._anim?.cancel();
    const h = sub.offsetHeight;
    sub.style.overflow = 'hidden';
    d._anim = sub.animate({ height: [`${h}px`, '0px'], opacity: [1, 0] }, opts);
    d._anim.onfinish = () => {
      d.open = false;
      d.classList.remove('is-closing');
      sub.style.overflow = '';
    };
  };

  groups.forEach((d) => {
    d.querySelector('summary').addEventListener('click', (e) => {
      e.preventDefault(); // kita yang atur buka-tutupnya supaya bisa dianimasikan

      if (isOpen(d)) { close(d); return; }

      // accordion hanya di dalam satu segmen role
      const scope = d.closest('[data-segment]') ?? document;
      groups.forEach((g) => g !== d && scope.contains(g) && isOpen(g) && close(g));
      open(d);
    });
  });
});