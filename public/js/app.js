// app.js — inisialisasi: tema terang/gelap (disimpan di localStorage).
(function () {
    const KEY = 'pos-theme';
    const apply = function (theme) {
        document.body.dataset.theme = theme;
        // Bootstrap 5.3: komponen bawaan (tabel, breadcrumb, teks) ikut mode gelap.
        document.documentElement.setAttribute('data-bs-theme', theme);
        document.querySelectorAll('[data-theme-toggle] i').forEach(function (i) {
            i.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        });
    };
    let saved = 'light';
    try { saved = localStorage.getItem(KEY) || 'light'; } catch (e) {}
    apply(saved);

    document.addEventListener('click', function (e) {
        if (!e.target.closest('[data-theme-toggle]')) return;
        e.preventDefault();
        const next = document.body.dataset.theme === 'dark' ? 'light' : 'dark';
        apply(next);
        try { localStorage.setItem(KEY, next); } catch (e) {}
    });
})();
