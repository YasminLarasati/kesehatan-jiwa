<?php

// Pengaturan yang sering diganti dikumpulkan di sini, supaya tidak tersebar di banyak file.
// Nilai aslinya bisa diatur lewat file .env.
return [
    'nama'    => env('PUSKESMAS_NAMA', 'Puskesmas Siwalankerto'),
    'kontak'  => env('PUSKESMAS_KONTAK', ''),

    // Link Google Drive untuk menu INFO KESEHATAN
    'link_info_kesehatan' => env('PUSKESMAS_LINK_INFO', 'https://drive.google.com/drive/folders/1oUvcNdb52-7w5do7SewPleH6McaqZg67'),

    // Google Sheet berisi tab formulir, pertanyaan, interpretasi (ID atau link).
    // Dipakai oleh perintah: php artisan formulir:impor
    'sheet_pertanyaan' => env('PUSKESMAS_SHEET_PERTANYAAN'),

    // Pengiriman hasil screening ke Google Sheet (lewat Google Apps Script).
    // Kosongkan keduanya untuk mematikan fitur ini.
    'sheet_hasil_url'   => env('PUSKESMAS_SHEET_HASIL_URL'),
    'sheet_hasil_token' => env('PUSKESMAS_SHEET_HASIL_TOKEN'),

    // Link Google Sheet hasil untuk tombol "Buka Spreadsheet" di halaman petugas (boleh dikosongkan).
    'sheet_hasil_link'  => env('PUSKESMAS_SHEET_HASIL_LINK'),

    // Pilihan dropdown "peran" untuk jalur anak (SDQ)
    'peran_pengisi_anak' => [
        'ibu'      => 'Ibu',
        'ayah'     => 'Ayah',
        'wali'     => 'Wali',
        'pengasuh' => 'Pengasuh',
        'guru'     => 'Guru',
    ],
];
