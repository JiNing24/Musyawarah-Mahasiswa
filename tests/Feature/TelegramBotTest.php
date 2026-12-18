<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Bot bantuan lupa password: mahasiswa kirim KTM + NIM + nama, admin cukup menekan satu tombol. */
class TelegramBotTest extends TestCase
{
    use RefreshDatabase, Dasar;

    private const RAHASIA = 'rahasia-webhook-uji';
    private const ADMIN = 111111;
    private const MHS_CHAT = 555555;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
        config([
            'musma.telegram.token' => '123:ABC',
            'musma.telegram.secret' => self::RAHASIA,
            'musma.telegram.admin' => [self::ADMIN],
            'musma.telegram.bot' => 'pemirateknik26_bot',
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
    }

    private function kirim(array $update, ?string $rahasia = self::RAHASIA)
    {
        return $this->postJson('/telegram/webhook', $update, $rahasia ? ['X-Telegram-Bot-Api-Secret-Token' => $rahasia] : []);
    }

    private function fotoKtm(string $caption, int $chat = self::MHS_CHAT, int $id = 1): array
    {
        return ['update_id' => $id, 'message' => [
            'message_id' => $id, 'chat' => ['id' => $chat, 'type' => 'private'],
            'from' => ['id' => $chat, 'first_name' => 'Eka', 'username' => 'eka_w'],
            'photo' => [['file_id' => 'kecil', 'width' => 90], ['file_id' => 'FOTO-KTM', 'width' => 1280]],
            'caption' => $caption,
        ]];
    }

    private function tombol(string $data, int $dari = self::ADMIN): array
    {
        return ['update_id' => 99, 'callback_query' => [
            'id' => 'cb1', 'from' => ['id' => $dari, 'first_name' => 'Dhika'], 'data' => $data,
            'message' => ['message_id' => 7, 'chat' => ['id' => $dari, 'type' => 'private'], 'caption' => 'Permintaan reset password'],
        ]];
    }

    /** @return array<int, array{0: string, 1: array}> metode dan isi tiap panggilan ke API Telegram */
    private function panggilan(): array
    {
        return Http::recorded()->map(fn ($r) => [basename(parse_url($r[0]->url(), PHP_URL_PATH)), $r[0]->data()])->values()->all();
    }

    private function metode(string $nama): array
    {
        return array_values(array_filter($this->panggilan(), fn ($p) => $p[0] === $nama));
    }

    public function test_webhook_menolak_rahasia_salah_dan_mati_bila_bot_belum_diatur(): void
    {
        $this->kirim($this->fotoKtm('2023551005 Eka'), 'salah')->assertForbidden();
        $this->kirim($this->fotoKtm('2023551005 Eka'), null)->assertForbidden();

        config(['musma.telegram.token' => null]);
        $this->kirim($this->fotoKtm('2023551005 Eka'))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_ktm_dengan_nim_terdaftar_diteruskan_ke_admin_dengan_tombol_reset(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $m = Mahasiswa::first();

        $this->kirim($this->fotoKtm('2023551005 Eka Wulandari'))->assertOk();

        [$foto] = $this->metode('sendPhoto');
        $this->assertSame(self::ADMIN, $foto[1]['chat_id']);
        $this->assertSame('FOTO-KTM', $foto[1]['photo'], 'memakai resolusi terbesar');
        $this->assertStringContainsString('2023551005', $foto[1]['caption']);
        $this->assertStringContainsString('Mhs 2023551005', $foto[1]['caption'], 'nama dari DPT');
        $this->assertStringContainsString('Eka Wulandari', $foto[1]['caption'], 'tulisan mahasiswa');
        $tombol = $foto[1]['reply_markup']['inline_keyboard'][0];
        $this->assertSame('r:'.$m->id.':'.self::MHS_CHAT, $tombol[0]['callback_data']);
        $this->assertSame('t:'.$m->id.':'.self::MHS_CHAT, $tombol[1]['callback_data']);

        $balasan = collect($this->metode('sendMessage'))->firstWhere(fn ($p) => $p[1]['chat_id'] === self::MHS_CHAT);
        $this->assertStringContainsString('diterima', $balasan[1]['text']);
    }

    public function test_ktm_berupa_file_juga_diterima(): void
    {
        $this->mahasiswa('terdaftar', '2023551005');
        $update = $this->fotoKtm('NIM 2023551005, Eka');
        unset($update['message']['photo']);
        $update['message']['document'] = ['file_id' => 'FILE-KTM', 'mime_type' => 'application/pdf', 'file_name' => 'ktm.pdf'];

        $this->kirim($update)->assertOk();

        [$dok] = $this->metode('sendDocument');
        $this->assertSame('FILE-KTM', $dok[1]['document']);
        $this->assertSame(self::ADMIN, $dok[1]['chat_id']);
    }

    public function test_nim_tidak_ada_atau_belum_mendaftar_dibalas_tanpa_mengganggu_admin(): void
    {
        $this->kirim($this->fotoKtm('2099999999 Siapa'))->assertOk();
        $this->dpt('2023551006', 'Belum Daftar');
        $this->kirim($this->fotoKtm('2023551006 Belum Daftar', self::MHS_CHAT, 2))->assertOk();

        $this->assertSame([], $this->metode('sendPhoto'));
        $teks = array_map(fn ($p) => $p[1]['text'], $this->metode('sendMessage'));
        $this->assertStringContainsString('tidak ditemukan', $teks[0]);
        $this->assertStringContainsString('belum pernah mendaftar', $teks[1]);
        $this->assertStringContainsString('/register', $teks[1]);
    }

    public function test_pesan_tanpa_ktm_atau_tanpa_nim_mendapat_petunjuk(): void
    {
        $this->kirim(['update_id' => 1, 'message' => ['message_id' => 1, 'chat' => ['id' => self::MHS_CHAT, 'type' => 'private'], 'from' => ['id' => self::MHS_CHAT], 'text' => '/start']])->assertOk();
        $this->kirim($this->fotoKtm('lupa password', self::MHS_CHAT, 2))->assertOk();

        $this->assertSame([], $this->metode('sendPhoto'));
        $teks = array_map(fn ($p) => $p[1]['text'], $this->metode('sendMessage'));
        $this->assertStringContainsString('KTM', $teks[0]);
        $this->assertStringContainsString('NIM', $teks[1]);
    }

    public function test_perintah_id_membalas_id_telegram_pengirim(): void
    {
        $this->kirim(['update_id' => 1, 'message' => ['message_id' => 1, 'chat' => ['id' => 4242, 'type' => 'private'], 'from' => ['id' => 4242], 'text' => '/id']])->assertOk();
        [$p] = $this->metode('sendMessage');
        $this->assertStringContainsString('4242', $p[1]['text']);
    }

    public function test_satu_tombol_admin_mereset_sandi_ke_nim_dan_memberi_tahu_mahasiswa(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $m = Mahasiswa::first();

        $this->kirim($this->tombol('r:'.$m->id.':'.self::MHS_CHAT))->assertOk();

        $this->assertTrue(Auth::validate(['nim' => '2023551005', 'password' => '2023551005']));
        $keMhs = collect($this->metode('sendMessage'))->firstWhere(fn ($p) => $p[1]['chat_id'] === self::MHS_CHAT);
        $this->assertStringContainsString('direset', $keMhs[1]['text']);
        [$edit] = $this->metode('editMessageCaption');
        $this->assertStringContainsString('Direset', $edit[1]['caption']);
        $this->assertStringContainsString('Dhika', $edit[1]['caption']);
        $this->assertArrayNotHasKey('reply_markup', $edit[1], 'tombol hilang setelah ditekan');
        $this->assertCount(1, $this->metode('answerCallbackQuery'));
    }

    public function test_tombol_tolak_tidak_mereset_dan_mahasiswa_diminta_kirim_ulang(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $m = Mahasiswa::first();

        $this->kirim($this->tombol('t:'.$m->id.':'.self::MHS_CHAT))->assertOk();

        $this->assertFalse(Auth::validate(['nim' => '2023551005', 'password' => '2023551005']));
        $keMhs = collect($this->metode('sendMessage'))->firstWhere(fn ($p) => $p[1]['chat_id'] === self::MHS_CHAT);
        $this->assertStringContainsString('ditolak', $keMhs[1]['text']);
        [$edit] = $this->metode('editMessageCaption');
        $this->assertStringContainsString('Ditolak', $edit[1]['caption']);
    }

    public function test_tombol_dari_bukan_admin_diabaikan(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $m = Mahasiswa::first();

        $this->kirim($this->tombol('r:'.$m->id.':'.self::MHS_CHAT, 999))->assertOk();

        $this->assertFalse(Auth::validate(['nim' => '2023551005', 'password' => '2023551005']));
        $this->assertSame([], $this->metode('sendMessage'));
        $this->assertSame([], $this->metode('editMessageCaption'));
    }

    public function test_akun_panitia_tidak_bisa_direset_lewat_bot(): void
    {
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $u->roles()->sync([Role::where('name', 'admin')->value('id')]);
        $m = Mahasiswa::first();

        $this->kirim($this->fotoKtm('2023551005 Eka'))->assertOk();
        $this->kirim($this->tombol('r:'.$m->id.':'.self::MHS_CHAT))->assertOk();

        $this->assertSame([], $this->metode('sendPhoto'));
        $this->assertFalse(Auth::validate(['nim' => '2023551005', 'password' => '2023551005']));
    }

    public function test_satu_chat_dibatasi_tiga_permintaan_per_sepuluh_menit(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        for ($i = 1; $i <= 4; $i++) {
            $this->kirim($this->fotoKtm('2023551005 Eka', self::MHS_CHAT, $i))->assertOk();
        }
        $this->assertCount(3, $this->metode('sendPhoto'));
    }

    public function test_pesan_dari_grup_diabaikan(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $u = $this->fotoKtm('2023551005 Eka');
        $u['message']['chat']['type'] = 'group';
        $this->kirim($u)->assertOk();
        Http::assertNothingSent();
    }

    public function test_perintah_pasang_webhook_memakai_url_dan_rahasia(): void
    {
        config(['app.url' => 'https://pemirateknik26.web.id']);
        $this->artisan('musma:telegram', ['aksi' => 'pasang'])->assertSuccessful();

        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/bot123:ABC/setWebhook')
            && $r['url'] === 'https://pemirateknik26.web.id/telegram/webhook'
            && $r['secret_token'] === self::RAHASIA
            && $r['allowed_updates'] === ['message', 'callback_query']);
    }

    public function test_halaman_bantuan_mengarah_ke_bot_dan_meminta_ss_atau_file_ktm(): void
    {
        $this->get('/bantuan')->assertOk()
            ->assertSee('https://t.me/pemirateknik26_bot', false)
            ->assertSee('Chat bot @pemirateknik26_bot')->assertDontSee('$bot', false)
            ->assertSee('screenshot atau file KTM')
            ->assertSee('@I_KOMANG_DHIKA_PRABASWARA');

        config(['musma.telegram.bot' => null]);
        $this->get('/bantuan')->assertOk()
            ->assertSee('https://t.me/I_KOMANG_DHIKA_PRABASWARA', false)
            ->assertDontSee('t.me/pemirateknik26_bot', false);
    }
}
