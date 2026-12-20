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

    // Batas waktu pembayaran bawaan saat Marketing membuat pesanan (hari).
    'payment_due_days' => 7,
];
