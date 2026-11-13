// Collapse / expand the sidebar with any element that has [data-sidebar-toggle].
const root = document.documentElement;
const KEY = 'sidebar-collapsed';

function save(collapsed) {
    try { localStorage.setItem(KEY, collapsed ? '1' : '0'); } catch (e) { /* storage unavailable */ }
}

try {
    if (localStorage.getItem(KEY) === '1') root.classList.add('sidebar-collapsed');
} catch (e) { /* storage unavailable */ }

document.addEventListener('click', (event) => {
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