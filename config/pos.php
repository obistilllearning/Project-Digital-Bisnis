<?php

/*
 * Identitas toko untuk struk & invoice. Atur di .env:
 * POS_STORE_NAME, POS_STORE_ADDRESS, POS_STORE_PHONE, POS_RECEIPT_FOOTER
 */
return [
    'store_name' => env('POS_STORE_NAME', env('APP_NAME', 'Kasivo')),
    'store_address' => env('POS_STORE_ADDRESS', 'Jl. Contoh No. 1, Jakarta'),
    'store_phone' => env('POS_STORE_PHONE'),
    'receipt_footer' => env('POS_RECEIPT_FOOTER', 'Terima kasih atas kunjungan Anda'),

    'payment_methods' => [
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer',
    ],
];
