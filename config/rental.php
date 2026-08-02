<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kontrak data persewaan
    |--------------------------------------------------------------------------
    |
    | Semua dropdown customer, admin, request validation, rule engine, dan
    | checkout harus memakai daftar ini. Data lama tetap dibaca melalui alias
    | di App\Support\RentalOptions.
    */
    'jenis_acara' => [
        'Pernikahan',
        'Wisuda',
        'Lamaran',
        'Pesta',
        'Pemotretan',
        'Lainnya',
    ],

    'kategori_adat' => [
        'Jawa',
        'Sunda',
        'Minang',
        'Batak',
        'Bugis',
        'Bali',
        'Tidak Ada',
        'Lainnya',
    ],

    /*
     * Jenis acara yang memang meminta detail adat pada form customer.
     * Daftar yang sama dipakai untuk mereset field tidak relevan pada admin.
     */
    'kategori_adat_relevant_for' => [
        'Pernikahan',
    ],

    /*
     * Sesuai pseudocode, gender hanya menjadi kondisi pada cabang Wisuda.
     */
    'gender_relevant_for' => [
        'Wisuda',
    ],

    /*
     * Kebutuhan rias dibaca oleh dua rule spesifik:
     * Pernikahan Jawa dan Wisuda Perempuan.
     */
    'butuh_rias_relevant_for' => [
        'Pernikahan',
        'Wisuda',
    ],

    'gender' => [
        'Perempuan',
        'Laki-laki',
        'Tidak Ditentukan',
    ],

    'budget' => [
        'Rendah',
        'Menengah',
        'Tinggi',
        'Custom',
    ],

    /*
     * Jenis item hanya menentukan perilaku stok dan tampilan umum.
     * Pengelompokan bisnis yang fleksibel, seperti Pakaian Adat atau
     * Pakaian Karnaval, dikelola melalui tabel categories.
     */
    'item_types' => [
        'pakaian' => 'Pakaian',
        'aksesoris' => 'Aksesoris',
        'jasa_rias' => 'Jasa Rias',
    ],

    'package_categories' => [
        'Pernikahan',
        'Wisuda',
        'Lamaran',
        'Pesta',
        'Pemotretan',
        'Hemat',
        'Custom',
        'Lainnya',
    ],

    /*
     * Status lama tetap dipertahankan agar histori transaksi tidak rusak.
     * Nilai expired ditambahkan untuk membedakan kedaluwarsa dari pembatalan.
     */
    'order_statuses' => [
        'pending',
        'confirmed',
        'booked',
        'in_progress',
        'completed',
        'success',
        'cancelled',
        'expired',
    ],

    'payment_statuses' => [
        'pending',
        'paid',
        'failed',
        'expired',
        'refunded',
    ],

    'seed_admin_password' => env('SEED_ADMIN_PASSWORD'),
    'seed_customer_password' => env('SEED_CUSTOMER_PASSWORD'),
];
