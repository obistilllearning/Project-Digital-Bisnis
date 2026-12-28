<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kebijakan Privasi — {{ config('pos.store_name') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; max-width: 720px; margin: 0 auto; padding: 24px; color: #1F2937; line-height: 1.6; }
        h1 { color: #1D4ED8; font-size: 1.6rem; }
        h2 { font-size: 1.1rem; margin-top: 1.6rem; }
        .muted { color: #6B7280; font-size: .9rem; }
    </style>
</head>
<body>
    <h1>Kebijakan Privasi {{ config('pos.store_name') }}</h1>
    <p class="muted">Terakhir diperbarui: {{ formatDate(now(), 'd F Y') }}</p>

    {{-- CONTOH: sesuaikan dengan kebijakan dan kondisi bisnis Anda sebelum dipublikasikan. --}}
    <h2>Data yang kami kumpulkan</h2>
    <p>Nama, email, nomor HP, dan foto profil akun kasir/admin; serta data transaksi (produk, jumlah, metode pembayaran, waktu) yang dibuat melalui aplikasi.</p>

    <h2>Penggunaan data</h2>
    <p>Data digunakan hanya untuk operasional kasir: mencatat penjualan, mengelola stok, shift kasir, dan laporan usaha.</p>

    <h2>Penyimpanan & keamanan</h2>
    <p>Data disimpan di server milik pengelola toko. Akses dilindungi login dan pembatasan peran (pemilik, admin, kasir).</p>

    <h2>Hapus akun</h2>
    <p>Pengguna dapat menghapus akunnya sendiri dari menu Profil (web) atau aplikasi. Data pribadi akan dihapus (anonymize); riwayat transaksi tetap disimpan untuk keperluan pembukuan.</p>

    <h2>Kontak</h2>
    <p>{{ config('pos.store_address') }}@if (config('pos.store_phone')) · {{ config('pos.store_phone') }}@endif</p>
</body>
</html>
