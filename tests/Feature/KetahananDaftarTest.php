<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Pendaftaran tetap lancar saat sinyal lambat, jaringan dipakai bersama, atau halaman lama dibuka. */
class KetahananDaftarTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
        Storage::fake('public');
    }

    public function test_nim_dengan_spasi_atau_tanda_tetap_bisa_mendaftar(): void
    {
        $this->dpt('2023551005', 'Eka Wulandari');
        $this->post('/register', [
            'register_nim' => ' 2023 551-005 ', 'register_password' => 'rahasia1', 'password_confirmation' => 'rahasia1',
            'file_url' => UploadedFile::fake()->image('ktm.png'),
        ])->assertRedirect(route('home'));
        $this->assertSame(1, Mahasiswa::count());
    }

    public function test_cek_nama_menerima_nim_dengan_spasi(): void
    {
        $this->dpt('260531211006', 'Putu Contoh');
        $this->post('/register/fetch', ['query' => '2605 3121 1006'])->assertOk()->assertSee('Putu Contoh');
    }

    public function test_sesi_habis_saat_mengirim_form_kembali_ke_form_dengan_pesan_jelas(): void
    {
        Route::middleware('web')->post('/uji-sesi-habis', fn () => throw new TokenMismatchException());

        $this->from('/register')->post('/uji-sesi-habis', ['register_nim' => '2023551005', 'register_password' => 'rahasia1'])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['sesi'])
            ->assertSessionHasInput('register_nim', '2023551005')
            ->assertSessionMissing('_old_input.register_password');
    }

    public function test_sesi_habis_pada_permintaan_latar_tetap_419_agar_skrip_memberi_pesan(): void
    {
        Route::middleware('web')->post('/uji-sesi-habis', fn () => throw new TokenMismatchException());

        $this->post('/uji-sesi-habis', [], ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(419);
    }

    public function test_cek_nama_cukup_longgar_untuk_banyak_mahasiswa_di_satu_jaringan(): void
    {
        // Satu Wi-Fi kampus / operator seluler: banyak mahasiswa tampil dengan IP yang sama.
        for ($i = 0; $i < 180; $i++) {
            $this->post('/register/fetch', ['query' => '2023551'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)])->assertOk();
        }
        $this->post('/register/fetch', ['query' => '2023551999'])->assertStatus(429);
    }

    public function test_form_daftar_dan_unggah_ulang_tidak_terkirim_dua_kali(): void
    {
        $this->get('/register')->assertSee('data-kirim-sekali', false);
        $js = file_get_contents(public_path('js/ui.js'));
        $this->assertStringContainsString('form[data-kirim-sekali]', $js);
        $this->assertStringContainsString("'pageshow'", $js);
    }

    public function test_skrip_cek_nama_mengabaikan_balasan_lama_dan_mengulang_saat_koneksi_putus(): void
    {
        $js = file_get_contents(public_path('js/ui.js'));
        $this->assertStringContainsString('ke !== urutanCek', $js);
        $this->assertStringContainsString('Koneksi lambat', $js);
    }
}
