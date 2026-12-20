<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Pemilih bisa mengganti sandinya sendiri; reset dari admin menjadi 0000 (ganti sandi tidak diwajibkan). */
class SandiPemilihTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    private function ganti(array $isi = [])
    {
        return $this->put('/ganti-sandi', $isi + ['sandi_lama' => 'rahasia1', 'sandi_baru' => 'SandiBaru#2026', 'sandi_baru_confirmation' => 'SandiBaru#2026']);
    }

    public function test_halaman_hanya_untuk_pemilih_yang_login(): void
    {
        $this->get('/ganti-sandi')->assertRedirect('/login');
        $this->actingAs($this->staf('admin'))->get('/ganti-sandi')->assertForbidden();
        $this->actingAs($this->mahasiswa('terverifikasi', '2023551005'))->get('/ganti-sandi')
            ->assertOk()->assertSee('Ganti sandi')->assertSee('2023551005');
    }

    public function test_menu_ganti_sandi_tampil_untuk_pemilih_di_beranda(): void
    {
        $this->actingAs($this->mahasiswa())->get('/')->assertSee(url('ganti-sandi'), false);
        $this->actingAs($this->staf('admin'))->get('/')->assertDontSee(url('ganti-sandi'), false);
        auth()->logout();
        $this->get('/')->assertDontSee(url('ganti-sandi'), false);
    }

    public function test_pemilih_berhasil_ganti_lalu_login_dengan_sandi_baru(): void
    {
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $this->actingAs($u);
        $this->ganti()->assertRedirect('/ganti-sandi')->assertSessionHas('status');
        $this->assertTrue(Hash::check('SandiBaru#2026', $u->fresh()->password));
        $this->assertSame('terverifikasi', Mahasiswa::first()->status, 'status pemilih tidak berubah');

        auth()->logout();
        $this->post('/login', ['nim' => '2023551005', 'password' => 'SandiBaru#2026'])->assertRedirect('/');
    }

    public function test_sandi_lama_salah_atau_sandi_baru_nim_atau_0000_ditolak(): void
    {
        $this->actingAs($this->mahasiswa('terverifikasi', '2023551005'));

        $this->ganti(['sandi_lama' => 'salah'])->assertSessionHasErrors(['sandi_lama' => 'Sandi lama salah.']);
        foreach (['2023551005', '0000'] as $mudah) {
            $this->ganti(['sandi_baru' => $mudah, 'sandi_baru_confirmation' => $mudah])
                ->assertSessionHasErrors('sandi_baru');
        }
        $this->assertTrue(Auth::validate(['nim' => '2023551005', 'password' => 'rahasia1']));
    }

    public function test_percobaan_ganti_sandi_pemilih_dibatasi(): void
    {
        $this->actingAs($this->mahasiswa());
        for ($i = 0; $i < 5; $i++) {
            $this->ganti(['sandi_lama' => 'salah']);
        }
        $this->ganti(['sandi_lama' => 'salah'])->assertStatus(429);
    }

    public function test_reset_admin_menjadi_0000_bukan_nim_dan_ganti_sandi_tidak_wajib(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $m = Mahasiswa::first();

        $this->actingAs($this->staf('admin'))->put("/admin/mahasiswa/reset-sandi/{$m->id}")
            ->assertOk()->assertSee('0000');
        $this->assertTrue(Auth::validate(['nim' => '2023551005', 'password' => '0000']));
        $this->assertFalse(Auth::validate(['nim' => '2023551005', 'password' => '2023551005']));

        // Tidak wajib ganti: setelah login dengan 0000 pemilih langsung ke beranda seperti biasa.
        auth()->logout();
        $this->post('/login', ['nim' => '2023551005', 'password' => '0000'])->assertRedirect('/');
        $this->get('/')->assertOk();
        $this->actingAs(\App\Models\User::where('nim', '2023551005')->first())
            ->ganti(['sandi_lama' => '0000'])->assertRedirect('/ganti-sandi');
    }

    public function test_bantuan_tidak_mengumumkan_sandi_reset_dan_menyebut_menu_ganti_sandi(): void
    {
        $this->get('/bantuan')->assertOk()
            ->assertDontSee('0000')
            ->assertDontSee('NIM Anda sendiri')
            ->assertSee('password sementara')
            ->assertSee('Ganti sandi');
    }
}
