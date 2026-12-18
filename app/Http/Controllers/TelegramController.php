<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\Telegram;
use App\Support\ResetSandi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Bot bantuan lupa password.
 * Mahasiswa mengirim screenshot/file KTM dengan keterangan NIM dan nama. Bot meneruskannya ke panitia
 * (TELEGRAM_ADMIN_IDS) dengan tombol "Reset ke NIM" dan "Tolak"; satu tekan langsung diproses.
 */
class TelegramController extends Controller
{
    /** Batas permintaan yang diteruskan ke panitia per chat mahasiswa. */
    private const MAKS_PERMINTAAN = 3;
    private const DETIK_JEDA = 600;

    public function __construct(private Telegram $tg)
    {
    }

    public function webhook(Request $request)
    {
        abort_unless($this->tg->aktif(), 404);
        $rahasia = (string) config('musma.telegram.secret');
        abort_unless($rahasia !== '' && hash_equals($rahasia, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        try {
            if ($cb = $request->input('callback_query')) {
                $this->tombol($cb);
            } elseif ($msg = $request->input('message')) {
                $this->pesanMasuk($msg);
            }
        } catch (\Throwable $e) {
            report($e); // tetap 200 agar Telegram tidak mengirim ulang terus-menerus
        }

        return response()->json(['ok' => true]);
    }

    private function pesanMasuk(array $msg): void
    {
        if (($msg['chat']['type'] ?? '') !== 'private') {
            return;
        }
        $chat = $msg['chat']['id'];
        $teks = trim((string) ($msg['text'] ?? $msg['caption'] ?? ''));

        if (Str::startsWith($teks, '/id')) {
            $this->tg->pesan($chat, 'ID Telegram Anda: '.($msg['from']['id'] ?? $chat));

            return;
        }

        $berkas = $this->berkasKtm($msg);
        if (! $berkas) {
            $this->tg->pesan($chat, $this->petunjuk());

            return;
        }

        if (! preg_match('/(?<!\d)(\d{10,12})(?!\d)/', $teks, $cocok)) {
            $this->tg->pesan($chat, 'Tulis NIM dan nama lengkap Anda di keterangan (caption) saat mengirim screenshot atau file KTM. Contoh: 2505551056 I Made Contoh');

            return;
        }
        $nim = $cocok[1];

        $user = User::where('nim', $nim)->first();
        if (! $user) {
            $this->tg->pesan($chat, "NIM {$nim} tidak ditemukan di daftar pemilih (DPT). Periksa kembali NIM Anda.");

            return;
        }
        $mahasiswa = Mahasiswa::where('user_id', $user->id)->first();
        if (! $mahasiswa) {
            $this->tg->pesan($chat, "NIM {$nim} belum pernah mendaftar, jadi belum punya password. Silakan daftar di ".url('/register'));

            return;
        }
        if ($user->hasRole('superadmin|admin|sekre')) {
            $this->tg->pesan($chat, 'Akun ini tidak bisa direset lewat bot. Hubungi panitia secara langsung.');

            return;
        }

        $diteruskan = RateLimiter::attempt('tg-ktm|'.$chat, self::MAKS_PERMINTAAN, fn () => $this->teruskan($msg, $berkas, $user, $mahasiswa, $teks), self::DETIK_JEDA);
        $this->tg->pesan($chat, $diteruskan
            ? 'Permintaan Anda sudah diterima dan diteruskan ke panitia. Tunggu konfirmasi di chat ini.'
            : 'Permintaan Anda sudah kami terima sebelumnya. Mohon tunggu konfirmasi panitia sebelum mengirim lagi.');
    }

    /** @return array{0: string, 1: string}|null [metode kirim, file_id] */
    private function berkasKtm(array $msg): ?array
    {
        if (! empty($msg['photo'])) {
            return ['sendPhoto', end($msg['photo'])['file_id']];
        }
        $dok = $msg['document'] ?? null;
        if ($dok && (Str::startsWith($dok['mime_type'] ?? '', 'image/') || ($dok['mime_type'] ?? '') === 'application/pdf')) {
            return ['sendDocument', $dok['file_id']];
        }

        return null;
    }

    private function teruskan(array $msg, array $berkas, User $user, Mahasiswa $mahasiswa, string $tulisan): void
    {
        $chat = $msg['chat']['id'];
        $dari = $msg['from'] ?? [];
        $akun = trim(($dari['first_name'] ?? '').' '.(isset($dari['username']) ? '@'.$dari['username'] : ''));

        $keterangan = "Permintaan reset password\n"
            ."NIM: {$user->nim}\n"
            ."Nama di DPT: {$user->name}\n"
            .'Prodi: '.($user->prodi->nama_prodi ?? '-')."\n"
            ."Status: {$mahasiswa->status}\n"
            .'Ditulis mahasiswa: '.Str::limit($tulisan, 200)."\n"
            ."Telegram: {$akun} (id {$chat})\n\n"
            .'Cocokkan KTM dengan NIM dan nama di atas sebelum menekan Reset.';

        [$metode, $fileId] = $berkas;
        $kunci = $metode === 'sendPhoto' ? 'photo' : 'document';
        foreach (config('musma.telegram.admin') as $admin) {
            $this->tg->panggil($metode, [
                'chat_id' => $admin,
                $kunci => $fileId,
                'caption' => $keterangan,
                'reply_markup' => ['inline_keyboard' => [[
                    ['text' => '✅ Reset ke NIM', 'callback_data' => "r:{$mahasiswa->id}:{$chat}"],
                    ['text' => '❌ Tolak', 'callback_data' => "t:{$mahasiswa->id}:{$chat}"],
                ]]],
            ]);
        }
    }

    private function tombol(array $cb): void
    {
        $admin = (int) ($cb['from']['id'] ?? 0);
        if (! in_array($admin, config('musma.telegram.admin'), true)) {
            $this->tg->panggil('answerCallbackQuery', ['callback_query_id' => $cb['id'], 'text' => 'Hanya panitia yang bisa memakai tombol ini.']);

            return;
        }
        if (! preg_match('/^([rt]):(\d+):(-?\d+)$/', (string) ($cb['data'] ?? ''), $d)) {
            return;
        }
        [, $aksi, $idMahasiswa, $chatMhs] = $d;
        $chatMhs = (int) $chatMhs;

        $mahasiswa = Mahasiswa::find($idMahasiswa);
        $user = $mahasiswa ? User::find($mahasiswa->user_id) : null;
        if (! $user) {
            $this->tg->panggil('answerCallbackQuery', ['callback_query_id' => $cb['id'], 'text' => 'Pendaftaran ini sudah tidak ada.']);

            return;
        }

        $waktu = now()->format('d-m-Y H:i').' WITA';
        $nama = $cb['from']['first_name'] ?? 'panitia';
        if ($aksi === 'r') {
            if (! ResetSandi::keNim($user)) {
                $this->tg->panggil('answerCallbackQuery', ['callback_query_id' => $cb['id'], 'text' => 'Akun panitia tidak bisa direset lewat bot.']);

                return;
            }
            $this->tg->pesan($chatMhs, "Password akun NIM {$user->nim} sudah direset menjadi NIM Anda.\n"
                .'Login di '.url('/login')." dengan NIM sebagai username dan password.");
            $hasil = "✅ Direset ke NIM oleh {$nama} ({$waktu})";
            $balas = 'Password direset menjadi NIM.';
        } else {
            $this->tg->pesan($chatMhs, "Permintaan reset password untuk NIM {$user->nim} ditolak karena data belum bisa dipastikan.\n"
                .'Kirim ulang screenshot atau file KTM yang jelas, dengan keterangan NIM dan nama lengkap.');
            $hasil = "❌ Ditolak oleh {$nama} ({$waktu})";
            $balas = 'Permintaan ditolak.';
        }

        // Tanpa reply_markup: tombol hilang sehingga tidak tertekan dua kali.
        $this->tg->panggil('editMessageCaption', [
            'chat_id' => $cb['message']['chat']['id'],
            'message_id' => $cb['message']['message_id'],
            'caption' => Str::limit(($cb['message']['caption'] ?? '')."\n\n".$hasil, 1000),
        ]);
        $this->tg->panggil('answerCallbackQuery', ['callback_query_id' => $cb['id'], 'text' => $balas]);
    }

    private function petunjuk(): string
    {
        return "Halo! Bot ini membantu mahasiswa yang lupa password Pemira Teknik.\n\n"
            ."Kirim screenshot atau file KTM Anda, dan tulis NIM serta nama lengkap di keterangan (caption). Contoh:\n"
            ."2505551056 I Made Contoh\n\n"
            .'Panitia akan mengecek data Anda. Jika sesuai, password direset menjadi NIM dan Anda diberi tahu di chat ini.';
    }
}
