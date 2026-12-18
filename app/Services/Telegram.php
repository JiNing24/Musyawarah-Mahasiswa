<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Panggilan ringkas ke Bot API Telegram. Kegagalan dicatat ke log dan tidak menghentikan aplikasi. */
class Telegram
{
    public function aktif(): bool
    {
        return (bool) config('musma.telegram.token');
    }

    public function panggil(string $metode, array $isi = []): array
    {
        try {
            $balasan = Http::timeout(10)->post('https://api.telegram.org/bot'.config('musma.telegram.token').'/'.$metode, $isi);
            if (! $balasan->successful()) {
                Log::warning('Telegram '.$metode.' gagal: '.$balasan->body());
            }

            return (array) $balasan->json();
        } catch (\Throwable $e) {
            Log::warning('Telegram '.$metode.' gagal: '.$e->getMessage());

            return ['ok' => false];
        }
    }

    public function pesan(int|string $chat, string $teks): array
    {
        return $this->panggil('sendMessage', ['chat_id' => $chat, 'text' => $teks, 'disable_web_page_preview' => true]);
    }
}
