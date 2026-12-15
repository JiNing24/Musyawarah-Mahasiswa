<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Dasar;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    public function test_halaman_login_dan_beranda_tampil_untuk_tamu(): void
    {
        $this->get('/login')->assertOk()->assertSee('Selamat Datang');
        $this->get('/')->assertOk()->assertSee('E-Voting Center');
    }

    public function test_login_dengan_nim_berhasil_dan_diarahkan_ke_beranda(): void
    {
        $this->mahasiswa();
        $this->post('/login', ['nim' => '2023551005', 'password' => 'rahasia1'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_password_salah_ditolak(): void
    {
        $this->mahasiswa();
        $this->from('/login')->post('/login', ['nim' => '2023551005', 'password' => 'salah'])->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_nim_dpt_yang_belum_mendaftar_tidak_bisa_login(): void
    {
        $this->dpt('2023551005');
        $this->post('/login', ['nim' => '2023551005', 'password' => ''])->assertSessionHasErrors();
        $this->post('/login', ['nim' => '2023551005', 'password' => 'apa saja'])->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_lima_percobaan_gagal_mengunci_pasangan_nim_dan_ip(): void
    {
        $this->mahasiswa();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['nim' => '2023551005', 'password' => 'salah'])->assertStatus(302);
        }
        // setelah terkunci, sandi yang benar pun ditolak dengan pesan tunggu
        $this->post('/login', ['nim' => '2023551005', 'password' => 'rahasia1'])->assertSessionHasErrors('nim');
        $this->assertGuest();
        $this->postJson('/login', ['nim' => '2023551005', 'password' => 'rahasia1'])->assertStatus(429);
        // NIM lain tidak ikut terkunci
        $this->mahasiswa('terdaftar', '2023551099');
        $this->post('/login', ['nim' => '2023551099', 'password' => 'rahasia1'])->assertRedirect('/');
    }

    public function test_yang_sudah_masuk_diarahkan_dari_halaman_tamu(): void
    {
        $u = $this->mahasiswa();
        foreach (['/login', '/register'] as $p) {
            $this->actingAs($u)->get($p)->assertRedirect('/');
        }
    }

    public function test_logout_post_dan_get(): void
    {
        $u = $this->mahasiswa();
        $this->actingAs($u)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->actingAs($u)->get('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_rute_yang_butuh_login_mengalihkan_tamu(): void
    {
        $this->get('/chart')->assertRedirect('/login');
        $this->post('/vote')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }
}
