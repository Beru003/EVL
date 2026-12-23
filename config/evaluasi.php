<?php

// Nilai prototipe EVL. Ubah di sini setelah validasi bersama pembimbing.
return [
    'display_timezone' => env('EVL_DISPLAY_TIMEZONE', 'Asia/Jakarta'),
    'soffice_binary' => env('SOFFICE_BINARY', 'soffice'),
    'impact_max' => 5,
    'score_max' => 100,
    'volume_threshold' => 20,
    'volume_increment' => 1,
    // Ambang sementara hasil adaptasi Cann dkk. (2025), menunggu validasi EVL.
    'semantic_similarity_threshold' => (float) env('EVL_SEMANTIC_THRESHOLD', 0.70),
    'ai_enabled' => (bool) env('EVL_AI_ENABLED', true),
    'embedding_model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
    'recommendation_model' => env('OPENAI_RECOMMENDATION_MODEL', 'gpt-6-luna'),
    'semantic_max_segments' => 200,
    'types' => [
        'nik' => ['label' => 'NIK', 'impact' => 4],
        'credit_card' => ['label' => 'Kartu pembayaran (debit/kredit)', 'impact' => 4],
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
