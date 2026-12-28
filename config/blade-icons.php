<?php

/*
 * Override sebagian konfigurasi blade-ui-kit/blade-icons.
 *
 * Paket ini secara default mendaftarkan komponen <x-icon> sendiri (untuk SVG),
 * yang bentrok dengan komponen kita resources/views/components/icon.blade.php
 * (Font Awesome, Step 05). Komponen SVG bawaan paket kita pindah ke <x-svg-icon>.
 * Heroicons tetap bisa dipakai: <x-heroicon-o-home class="w-5 h-5" /> atau @svg('heroicon-o-home').
 */
return [
    'components' => [
        'disabled' => false,
        'default' => 'svg-icon',
    ],
];
