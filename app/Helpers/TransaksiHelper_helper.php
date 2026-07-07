<?php

if (!function_exists('hitung_ppn')) {
    function hitung_ppn($total_harga)
    {
        return 0.11 * $total_harga;
    }
}

if (!function_exists('hitung_biaya_admin')) {
    function hitung_biaya_admin($total_harga)
    {
        if ($total_harga <= 20000000) {
            return 0.006 * $total_harga;
        } elseif ($total_harga <= 40000000) {
            return 0.008 * $total_harga;
        } else {
            return 0.01 * $total_harga;
        }
    }
}

if (!function_exists('hitung_diskon_voucher')) {
    function hitung_diskon_voucher($total_harga, $voucher_code)
    {
        $code = strtoupper(trim($voucher_code));
        if ($code === 'FLASH10') {
            return 0.10 * $total_harga;
        } elseif ($code === 'FLASH15') {
            return 0.15 * $total_harga;
        } elseif ($code === 'MEMBER20') {
            return 0.20 * $total_harga;
        }
        return 0;
    }
}
