// scripts.js — helper umum: password toggle, image preview, currency mask.
window.togglePwd = function (id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.type = el.type === 'password' ? 'text' : 'password';
    const icon = document.querySelector('[data-toggle-pwd="' + id + '"] i');
    if (icon) icon.className = el.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
};

document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-toggle-pwd]');
    if (btn) togglePwd(btn.dataset.togglePwd);
});

// <input type="file" data-preview="#imgId">
document.addEventListener('change', function (e) {
    const input = e.target;
    if (!input.matches('input[type=file][data-preview]') || !input.files[0]) return;
    const img = document.querySelector(input.dataset.preview);
    if (img) img.src = URL.createObjectURL(input.files[0]);
});

// <input data-currency> → tampil 15.000, nilai asli di input hidden [name] via data-target
document.addEventListener('input', function (e) {
    const input = e.target;
    if (!input.matches('[data-currency]')) return;
    const digits = input.value.replace(/\D/g, '');
    input.value = digits ? Number(digits).toLocaleString('id-ID') : '';
    if (input.dataset.target) {
        const hidden = document.querySelector(input.dataset.target);
        if (hidden) hidden.value = digits;
    }
});
