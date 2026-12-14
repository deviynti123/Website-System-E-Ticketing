// Collapse / expand the sidebar with any element that has [data-sidebar-toggle].
const root = document.documentElement;
const KEY = 'sidebar-collapsed';

function save(collapsed) {
    try { localStorage.setItem(KEY, collapsed ? '1' : '0'); } catch (e) { /* storage unavailable */ }
}

try {
    if (localStorage.getItem(KEY) === '1') root.classList.add('sidebar-collapsed');
} catch (e) { /* storage unavailable */ }

// Segmen role di sidebar bisa dibuka / ditutup; pilihan disimpan per segmen.
const SEG_KEY = 'sidebar-segments';

function readSegments() {
    try { return JSON.parse(localStorage.getItem(SEG_KEY) || '{}'); } catch (e) { return {}; }
}

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const SEG_ANIM = { duration: 300, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' };

/** Buka / tutup satu segmen. Dengan animate = true, tingginya dianimasikan supaya halus. */
function setSegment(segment, open, animate = false) {
    const body = segment.querySelector('.sb-seg-body');
    segment.querySelector('[data-segment-toggle]')?.setAttribute('aria-expanded', open ? 'true' : 'false');
    segment.querySelector('.sb-seg-chev')?.classList.toggle('-rotate-90', !open);
    if (!body) return;

    body._anim?.cancel();

    if (!animate || reduceMotion) {
        body.classList.toggle('hidden', !open);
        return;
    }

    body.style.overflow = 'hidden';

    if (open) {
        body.classList.remove('hidden');
        const h = body.offsetHeight;
        body._anim = body.animate({ height: ['0px', `${h}px`], opacity: [0, 1] }, SEG_ANIM);
        body._anim.onfinish = () => { body.style.overflow = ''; };
        return;
    }

    const h = body.offsetHeight;
    body._anim = body.animate({ height: [`${h}px`, '0px'], opacity: [1, 0] }, SEG_ANIM);
    body._anim.onfinish = () => {
        body.classList.add('hidden');
        body.style.overflow = '';
    };
}

document.addEventListener('DOMContentLoaded', () => {
    const saved = readSegments();
    document.querySelectorAll('.sidebar [data-segment]').forEach((segment) => {
        const hasActive = segment.querySelector('[data-has-active]') !== null;
        // Segmen yang berisi halaman aktif selalu terbuka
        setSegment(segment, hasActive || saved[segment.dataset.segment] !== false);
    });
});

document.addEventListener('click', (event) => {
    const segToggle = event.target.closest('[data-segment-toggle]');
    if (segToggle) {
        const segment = segToggle.closest('[data-segment]');
        const open = segToggle.getAttribute('aria-expanded') !== 'true';
        setSegment(segment, open, true);
        try {
            const saved = readSegments();
            saved[segment.dataset.segment] = open;
            localStorage.setItem(SEG_KEY, JSON.stringify(saved));
        } catch (e) { /* storage unavailable */ }
        return;
    }

    // 1) The hamburger button: collapse on the first click, expand on the second.
    if (event.target.closest('[data-sidebar-toggle]')) {
        save(root.classList.toggle('sidebar-collapsed'));
        return;
    }

    // 2) Clicking a menu group while collapsed: expand the sidebar and open that group.
    const summary = event.target.closest('.sidebar summary');
    if (summary && root.classList.contains('sidebar-collapsed')) {
        event.preventDefault();
        root.classList.remove('sidebar-collapsed');
        summary.parentElement.open = true;
        save(false);
    }
});