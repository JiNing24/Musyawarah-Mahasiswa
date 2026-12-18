<?php

namespace App\Console\Commands;

use App\Services\Telegram;
use Illuminate\Console\Command;

/**
 * Pasang, cek, atau lepas webhook bot Telegram bantuan lupa password.
 * Contoh: php artisan musma:telegram pasang
 */
class TelegramBot extends Command
{
    protected $signature = 'musma:telegram {aksi=cek : pasang, cek, atau hapus}';

    protected $description = 'Pasang/cek/hapus webhook bot Telegram bantuan lupa password';

    public function handle(Telegram $tg): int
    {
        if (! $tg->aktif()) {
            $this->error('TELEGRAM_BOT_TOKEN di .env masih kosong. Isi, lalu jalankan php artisan config:cache.');

            return self::FAILURE;
        }

        switch ($this->argument('aksi')) {
            case 'pasang':
                $rahasia = (string) config('musma.telegram.secret');
                $url = rtrim((string) config('app.url'), '/').'/telegram/webhook';
                if (strlen($rahasia) < 16 || ! preg_match('/^[A-Za-z0-9_-]+$/', $rahasia)) {
                    $this->error('TELEGRAM_WEBHOOK_SECRET minimal 16 karakter (huruf, angka, _ atau -).');

                    return self::FAILURE;
                }
                if (! str_starts_with($url, 'https://')) {
                    $this->error("APP_URL harus diawali https:// (sekarang: {$url}).");

                    return self::FAILURE;
                }
                $hasil = $tg->panggil('setWebhook', [
                    'url' => $url,
                    'secret_token' => $rahasia,
                    'allowed_updates' => ['message', 'callback_query'],
                    'drop_pending_updates' => true,
                ]);
                ($hasil['ok'] ?? false) ? $this->info("Webhook terpasang: {$url}") : $this->error('Gagal: '.($hasil['description'] ?? 'tidak ada balasan dari Telegram'));

                return ($hasil['ok'] ?? false) ? self::SUCCESS : self::FAILURE;

            case 'hapus':
                $hasil = $tg->panggil('deleteWebhook');
                $this->info(($hasil['ok'] ?? false) ? 'Webhook dilepas. Bot berhenti menerima pesan.' : 'Gagal melepas webhook.');

                return self::SUCCESS;

            default:
                $bot = $tg->panggil('getMe');
                $info = $tg->panggil('getWebhookInfo')['result'] ?? [];
                $this->line('Bot      : @'.($bot['result']['username'] ?? '?'));
                $this->line('Webhook  : '.($info['url'] ?? '-') ?: '-');
                $this->line('Antrean  : '.($info['pending_update_count'] ?? 0).' pesan');
                $this->line('Error    : '.($info['last_error_message'] ?? '-'));
                $this->line('Admin ID : '.(implode(', ', config('musma.telegram.admin')) ?: 'BELUM DIISI (TELEGRAM_ADMIN_IDS)'));

                return self::SUCCESS;
        }
    }
}
