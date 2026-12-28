<?php

// Format helpers global (di-autoload via composer.json → autoload.files).

if (! function_exists('rupiah')) {
    /**
     * Format angka jadi string Rupiah Indonesia.
     * rupiah(1250000) → "Rp 1.250.000"
     * rupiah(1250000, false) → "1.250.000"
     */
    function rupiah(int|float|string|null $amount, bool $withPrefix = true): string
    {
        $amount = is_numeric($amount) ? (float) $amount : 0;
        $formatted = number_format(abs($amount), 0, ',', '.');
        $sign = $amount < 0 ? '-' : '';

        return $withPrefix ? $sign.'Rp '.$formatted : $sign.$formatted;
    }
}

if (! function_exists('formatDate')) {
    /**
     * Format datetime fleksibel pakai Carbon dengan locale aktif.
     * formatDate('2026-05-24 14:30') → "24 Mei 2026 14:30"
     * formatDate($order->transaction_time, 'd M Y') → "24 Mei 2026"
     */
    function formatDate(mixed $value, string $format = 'd M Y H:i', string $fallback = '—'): string
    {
        if (empty($value)) {
            return $fallback;
        }

        try {
            return \Illuminate\Support\Carbon::parse($value)
                ->locale(app()->getLocale())
                ->translatedFormat($format);
        } catch (\Throwable) {
            return $fallback;
        }
    }
}

if (! function_exists('initials')) {
    /**
     * Ambil 2 huruf inisial dari nama untuk avatar fallback.
     * initials("Admin Kasivo") → "AK"
     * initials("Kasivo") → "KA"
     */
    function initials(?string $name): string
    {
        if ($name === null || trim($name) === '') {
            return '?';
        }

        $parts = preg_split('/\s+/', trim($name));

        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr(end($parts), 0, 1));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 2));
    }
}
