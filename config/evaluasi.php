<?php

// Nilai prototipe EVL. Ubah di sini setelah validasi bersama pembimbing.
return [
    'soffice_binary' => env('SOFFICE_BINARY', 'soffice'),
    'impact_max' => 5,
    'score_max' => 100,
    'volume_threshold' => 20,
    'volume_increment' => 1,
    'types' => [
        'nik' => ['label' => 'NIK', 'impact' => 4],
        'credit_card' => ['label' => 'Kartu kredit', 'impact' => 4],
        'phone' => ['label' => 'Nomor telepon', 'impact' => 3],
        'email' => ['label' => 'Email', 'impact' => 2],
    ],
    'access' => [
        1 => 'Hanya pemilik dokumen',
        2 => 'Tim terbatas',
        3 => 'Beberapa kelompok internal',
        4 => 'Tautan dengan akses luas',
        5 => 'Publik',
    ],
    'categories' => [
        ['max' => 19, 'label' => 'Rendah'],
        ['max' => 59, 'label' => 'Sedang'],
        ['max' => 100, 'label' => 'Tinggi'],
    ],
];
