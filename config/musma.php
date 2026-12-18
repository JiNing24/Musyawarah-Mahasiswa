<?php

/*
 | Jadwal MUSMA (zona waktu aplikasi, WITA). Ubah di file .env, tanpa menyentuh kode:
 |   MUSMA_REGISTRASI_MULAI, MUSMA_REGISTRASI_TUTUP, MUSMA_VOTING_MULAI, MUSMA_VOTING_TUTUP
 | Format: "2026-01-07 06:00:00". Setelah mengubah .env jalankan: php artisan config:clear
 */
return [
    // Registrasi hanya ditampilkan (popup Alur dan hitung mundur); tidak memblokir /register.
    'registrasi_mulai' => env('MUSMA_REGISTRASI_MULAI', '2026-01-01 00:00:00'),
    'registrasi_tutup' => env('MUSMA_REGISTRASI_TUTUP', '2026-01-06 23:59:59'),
    // Voting ditegakkan di server pada POST /vote.
    'voting_mulai' => env('MUSMA_VOTING_MULAI', '2026-01-07 06:00:00'),
    'voting_tutup' => env('MUSMA_VOTING_TUTUP', '2026-01-07 18:00:00'),

    // Bot Telegram bantuan lupa password. Kosongkan TELEGRAM_BOT_TOKEN untuk mematikan bot.
    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'bot' => env('TELEGRAM_BOT_USERNAME'),
        // ID Telegram (angka) panitia yang boleh menekan tombol reset; pisahkan dengan koma.
        'admin' => array_values(array_filter(array_map('intval', explode(',', (string) env('TELEGRAM_ADMIN_IDS', ''))))),
    ],
];
