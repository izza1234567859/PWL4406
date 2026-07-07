<?php

if (!function_exists('hitung_ppn')) {
    function hitung_ppn($subtotal)
    {
        // PPN 12%
        return $subtotal * 0.12;
    }
}

if (!function_exists('hitung_biaya_admin')) {
    function hitung_biaya_admin($subtotal)
    {
        if ($subtotal <= 15000000) {
            return $subtotal * 0.005; // 0.5%
        } elseif ($subtotal <= 35000000) {
            return $subtotal * 0.007; // 0.7%
        } else {
            return $subtotal * 0.009; // 0.9%
        }
    }
}

if (!function_exists('hitung_diskon_kupon')) {
    function hitung_diskon_kupon($subtotal, $kode)
    {
        $kode = strtoupper(trim($kode));

        switch ($kode) {
            case 'HEMAT20':
                return [
                    'diskon' => $subtotal * 0.20,
                    'kode'   => $kode
                ];

            case 'HEMAT30':
                return [
                    'diskon' => $subtotal * 0.30,
                    'kode'   => $kode
                ];

            case 'MEMBER25':
                return [
                    'diskon' => $subtotal * 0.25,
                    'kode'   => $kode
                ];

            default:
                return [
                    'diskon' => 0,
                    'kode'   => null
                ];
        }
    }
}