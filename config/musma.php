<?php

/*
 | Jadwal MUSMA (zona waktu aplikasi, WITA). Ubah di file .env, tanpa menyentuh kode:
 |   MUSMA_REGISTRASI_MULAI, MUSMA_REGISTRASI_TUTUP, MUSMA_VOTING_MULAI, MUSMA_VOTING_TUTUP
 | Format: "2027-01-05 06:00:00". Setelah mengubah .env jalankan: php artisan config:clear
 */
return [
    // Registrasi hanya ditampilkan (popup Alur dan hitung mundur); tidak memblokir /register.
    'registrasi_mulai' => env('MUSMA_REGISTRASI_MULAI', '2026-12-31 00:00:00'),
    'registrasi_tutup' => env('MUSMA_REGISTRASI_TUTUP', '2027-01-04 23:59:59'),
    // Voting ditegakkan di server pada POST /vote.
    'voting_mulai' => env('MUSMA_VOTING_MULAI', '2027-01-05 06:00:00'),
    'voting_tutup' => env('MUSMA_VOTING_TUTUP', '2027-01-05 18:00:00'),
];
