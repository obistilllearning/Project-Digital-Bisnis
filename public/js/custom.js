// custom.js — konfirmasi hapus (SweetAlert2) + toast global.
(function () {
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    // <button class="confirm-delete" data-action="/url">Hapus</button>
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.confirm-delete');
        if (!btn) return;
        e.preventDefault();
        Swal.fire({
            title: btn.dataset.title || 'Yakin hapus?',
            text: btn.dataset.text || 'Aksi tidak bisa dibatalkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EF4444',
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
        }).then(function (r) {
            if (!r.isConfirmed) return;
            const f = document.createElement('form');
            f.method = 'POST';
            f.action = btn.dataset.action;
            f.innerHTML = '<input type="hidden" name="_token" value="' + csrf() + '">' +
                '<input type="hidden" name="_method" value="DELETE">';
            document.body.appendChild(f);
            f.submit();
        });
    });

    // <form data-confirm="Judul?" data-confirm-text="..."> → konfirmasi SweetAlert sebelum submit
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form.matches('form[data-confirm]') || form.dataset.confirmed) return;
        e.preventDefault();
        Swal.fire({
            title: form.dataset.confirm,
            text: form.dataset.confirmText || '',
            icon: form.dataset.confirmIcon || 'warning',
            showCancelButton: true,
            confirmButtonColor: form.dataset.confirmColor || '#EF4444',
            confirmButtonText: form.dataset.confirmButton || 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
        }).then(function (r) {
            if (!r.isConfirmed) return;
            form.dataset.confirmed = '1';
            form.submit();
        });
    });

    window.AppToast = function (type, msg) {
        return Swal.fire({
            toast: true, position: 'top-end', icon: type, title: msg,
            timer: 3500, timerProgressBar: true, showConfirmButton: false,
        });
    };
})();
