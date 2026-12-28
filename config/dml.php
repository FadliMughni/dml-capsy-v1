<?php

/*
|--------------------------------------------------------------------------
| Pengaturan khusus PT Duta Mitra Luhur
|--------------------------------------------------------------------------
| Rekening tujuan pembayaran yang ditampilkan ke member (UC-09).
| Nilai bawaan adalah CONTOH untuk demo — ganti lewat .env / Environment Variables Vercel.
*/

return [
    'payment' => [
        'bank_name' => env('PAYMENT_BANK_NAME', 'Bank Central Asia (BCA)'),
        'account_number' => env('PAYMENT_ACCOUNT_NUMBER', '123 456 7890'),
        'account_holder' => env('PAYMENT_ACCOUNT_HOLDER', 'PT Duta Mitra Luhur'),
        'is_example' => env('PAYMENT_ACCOUNT_NUMBER') === null,
    ],

    // Rekening USD untuk pesanan ekspor.
    'payment_usd' => [
        'bank_name' => env('PAYMENT_USD_BANK_NAME', 'Sample Bank, Jakarta, Indonesia'),
        'swift_code' => env('PAYMENT_USD_SWIFT_CODE', 'DEMOIDJA'),
        'account_number' => env('PAYMENT_USD_ACCOUNT_NUMBER', '987 654 3210'),
        'account_holder' => env('PAYMENT_USD_ACCOUNT_HOLDER', 'PT Duta Mitra Luhur'),
        'is_example' => env('PAYMENT_USD_ACCOUNT_NUMBER') === null,
    ],

    // Titik penyerahan barang ekspor: FOB (kapal) dan FCA (pesawat). Disalin ke pesanan saat harga ditetapkan.
    'export' => [
        'seaport' => env('EXPORT_SEAPORT', 'Tanjung Priok Port, Jakarta'),
        'airport' => env('EXPORT_AIRPORT', 'Soekarno-Hatta Airport, Tangerang'),
    ],

    // Batas waktu pembayaran bawaan saat Marketing membuat pesanan (hari).
    'payment_due_days' => 7,
];
