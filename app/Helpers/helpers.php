<?php

use App\Models\Setting;

if (! function_exists('rupiah')) {
    function rupiah(int|float $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}

if (! function_exists('smartpark_setting')) {
    function smartpark_setting(string $key, mixed $default = null): mixed
    {
        return Setting::nilai($key, $default);
    }
}

if (! function_exists('smartpark_status_label')) {
    function smartpark_status_label(string $status): string
    {
        return match ($status) {
            'kosong' => 'Kosong',
            'dipesan' => 'Dipesan',
            'terisi' => 'Terisi',
            'aktif' => 'Aktif',
            'menunggu_bayar' => 'Menunggu Bayar',
            'lunas' => 'Lunas',
            'kedaluwarsa' => 'Kedaluwarsa',
            'ditolak' => 'Ditolak',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}

if (! function_exists('smartpark_status_class')) {
    function smartpark_status_class(string $status): string
    {
        return match ($status) {
            'kosong' => 'success',
            'dipesan' => 'warning',
            'terisi', 'ditolak', 'kedaluwarsa' => 'danger',
            'aktif' => 'info',
            'menunggu_bayar' => 'warning',
            'lunas' => 'success',
            default => 'muted',
        };
    }
}
