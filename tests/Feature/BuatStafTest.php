<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Dasar;
use Tests\TestCase;

class BuatStafTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    public function test_membuat_admin_baru_lalu_bisa_login_dan_buka_admin(): void
    {
        $this->artisan('musma:admin', ['nim' => '900000001', '--nama' => 'Panitia Utama'])
            ->expectsQuestion('Sandi baru (minimal 8 karakter)', 'SandiKuat#2026')
            ->expectsQuestion('Ulangi sandi', 'SandiKuat#2026')
            ->expectsOutputToContain('Akun dibuat: 900000001 (Panitia Utama) sebagai admin.')
            ->assertSuccessful();

        $u = User::where('nim', '900000001')->first();
        $this->assertTrue($u->hasRole('admin'));
        $this->post('/login', ['nim' => '900000001', 'password' => 'SandiKuat#2026'])->assertRedirect('/');
        $this->get('/admin')->assertOk();
    }

    public function test_sekre_dan_ganti_sandi_serta_peran_akun_yang_ada(): void
    {
        $this->staf('admin', '900000002');
        $this->artisan('musma:admin', ['nim' => '900000002', '--role' => 'sekre'])
            ->expectsQuestion('Sandi baru (minimal 8 karakter)', 'SandiBaru123')
            ->expectsQuestion('Ulangi sandi', 'SandiBaru123')
            ->expectsOutputToContain('Akun diperbarui')
            ->assertSuccessful();

        $u = User::where('nim', '900000002')->first();
        $this->assertTrue($u->hasRole('sekre'));
        $this->assertFalse($u->hasRole('admin'));
        $this->assertTrue(Hash::check('SandiBaru123', $u->password));
    }

    public function test_sandi_pendek_atau_tidak_sama_ditolak(): void
    {
        $this->artisan('musma:admin', ['nim' => '900000003'])
            ->expectsQuestion('Sandi baru (minimal 8 karakter)', 'pendek')
            ->assertFailed();
        $this->artisan('musma:admin', ['nim' => '900000003'])
            ->expectsQuestion('Sandi baru (minimal 8 karakter)', 'SandiKuat1')
            ->expectsQuestion('Ulangi sandi', 'SandiKuat2')
            ->assertFailed();
        $this->assertNull(User::where('nim', '900000003')->first());
    }

    public function test_role_dan_nim_tidak_valid_ditolak(): void
    {
        $this->artisan('musma:admin', ['nim' => '900000004', '--role' => 'mahasiswa'])->assertFailed();
        $this->artisan('musma:admin', ['nim' => 'abc'])->assertFailed();
    }

    public function test_pemilih_terdaftar_tidak_bisa_dijadikan_staf(): void
    {
        $this->mahasiswa('terdaftar', '2023551005');
        $this->artisan('musma:admin', ['nim' => '2023551005'])->assertFailed();
        $this->assertFalse(User::where('nim', '2023551005')->first()->hasRole('admin'));
    }

    public function test_nim_dpt_butuh_konfirmasi(): void
    {
        $this->dpt('2023551006', 'Mhs DPT');
        $this->artisan('musma:admin', ['nim' => '2023551006'])
            ->expectsConfirmation('NIM 2023551006 (Mhs DPT) ada di DPT. Jika dijadikan staf, ia tidak bisa mendaftar sebagai pemilih. Lanjutkan?', 'no')
            ->assertFailed();
        $this->assertNull(User::where('nim', '2023551006')->value('password'));
    }
}
