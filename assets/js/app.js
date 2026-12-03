(() => {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebar-toggle');
    const backdrop = document.getElementById('sidebar-backdrop');

    if (sidebar && toggle && backdrop) {
        function closeSidebar() {
            sidebar.classList.remove('is-open');
            backdrop.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('is-open');
            backdrop.hidden = !isOpen;
            toggle.setAttribute('aria-expanded', String(isOpen));
        });
        backdrop.addEventListener('click', closeSidebar);
        sidebar.querySelectorAll('a.nav-link').forEach((link) => {
            link.addEventListener('click', closeSidebar);
        });
    }

    if (window.lucide) {
        window.lucide.createIcons();
    }
})();
