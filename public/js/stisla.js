// stisla.js — perilaku inti layout: toggle sidebar (mobile).
(function () {
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-toggle="sidebar"]')) {
            e.preventDefault();
            document.body.classList.toggle('sidebar-show');
        } else if (e.target.closest('.sidebar-overlay')) {
            document.body.classList.remove('sidebar-show');
        }
    });
})();
