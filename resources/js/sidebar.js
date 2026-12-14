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

function setSegment(segment, open) {
    segment.querySelector('.sb-seg-body')?.classList.toggle('hidden', !open);
    segment.querySelector('[data-segment-toggle]')?.setAttribute('aria-expanded', open ? 'true' : 'false');
    segment.querySelector('.sb-seg-chev')?.classList.toggle('-rotate-90', !open);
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
        const open = segment.querySelector('.sb-seg-body').classList.contains('hidden');
        setSegment(segment, open);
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