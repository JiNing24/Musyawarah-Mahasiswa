<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Mahasiswa;
use App\Models\Role;
use App\Models\Role_model;
use App\Models\Suara;
use Database\Seeders\StafSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Superadmin di atas admin: kelola calon, batalkan verifikasi; admin mereset sandi pemilih ke 0000. */
class SuperadminTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    public function test_superadmin_membuka_semua_halaman_panitia(): void
    {
        $sa = $this->staf('superadmin', '900000001');
        foreach (['/admin', '/admin/role', '/admin/calon', '/admin/calon/create', '/admin/mahasiswa', '/admin/mahasiswa/data', '/admin/absen', '/admin/sandi', '/chart'] as $p) {
            $this->actingAs($sa)->get($p)->assertOk();
        }
    }

    public function test_hanya_superadmin_yang_menambah_mengubah_menghapus_calon(): void
    {
        $this->dpt('2021511001', 'Andi Pratama');
        $c = $this->calon('SMFT', '2021521002', 'Budi');
        $isi = ['nim' => '2021511001', 'nama_panggilan' => 'Andi', 'visi' => 'V', 'misi' => 'M', 'jenis_calon' => 'SMFT', 'photo_url' => UploadedFile::fake()->image('a.png')];
        $ubah = ['user_id' => $c->user_id, 'nama_panggilan' => 'Budi X', 'visi' => 'V', 'misi' => 'M', 'jenis_calon' => 'SMFT'];

        foreach (['admin' => '999999999', 'sekre' => '999999998'] as $peran => $nim) {
            $this->actingAs($this->staf($peran, $nim));
            $this->get('/admin/calon/create')->assertForbidden();
            $this->post('/admin/calon/store', $isi)->assertForbidden();
            $this->get("/admin/calon/edit/{$c->id}")->assertForbidden();
            $this->put("/admin/calon/update/{$c->id}", $ubah)->assertForbidden();
            $this->delete("/admin/calon/delete/{$c->id}")->assertForbidden();
            $this->get('/admin/calon')->assertOk()->assertDontSee('Tambah calon')->assertDontSee('admin/calon/edit/', false);
        }
        $this->assertSame(['Budi', 1], [$c->fresh()->nama_panggilan, Calon::count()]);

        $this->actingAs($this->staf('superadmin', '900000001'));
        $this->get('/admin/calon')->assertSee('Tambah calon')->assertSee('admin/calon/edit/', false);
        $this->post('/admin/calon/store', $isi)->assertRedirect('admin/calon');
        $this->put("/admin/calon/update/{$c->id}", $ubah)->assertRedirect('admin/calon');
        $this->assertSame(['Budi X', 2], [$c->fresh()->nama_panggilan, Calon::count()]);
    }

    public function test_superadmin_membatalkan_verifikasi_admin_tidak_bisa(): void
    {
        $this->mahasiswa('terverifikasi');
        $m = Mahasiswa::first();
        $m->forceFill(['verified_at' => '2026-12-18'])->save();

        $this->actingAs($this->staf('admin'))->put("/admin/mahasiswa/batal-verif/{$m->id}")->assertForbidden();
        $this->actingAs($this->staf('sekre', '999999998'))->put("/admin/mahasiswa/batal-verif/{$m->id}")->assertForbidden();
        $this->assertSame('terverifikasi', $m->fresh()->status);

        $this->actingAs($this->staf('superadmin', '900000001'))->put("/admin/mahasiswa/batal-verif/{$m->id}")->assertOk();
        $this->assertSame('terdaftar', $m->fresh()->status);
        $this->assertNull($m->fresh()->verified_at);
    }

    public function test_batal_verifikasi_ditolak_untuk_yang_sudah_memilih(): void
    {
        $this->mahasiswa('voted');
        $m = Mahasiswa::first();
        $this->actingAs($this->staf('superadmin', '900000001'))->put("/admin/mahasiswa/batal-verif/{$m->id}")->assertStatus(422);
        $this->assertSame('voted', $m->fresh()->status);
    }

    public function test_hapus_pendaftar_terverifikasi_hanya_superadmin(): void
    {
        $u = $this->mahasiswa('terverifikasi');
        $m = Mahasiswa::first();

        $this->actingAs($this->staf('admin'))->delete("/admin/mahasiswa/delete/{$m->id}")->assertForbidden();
        $this->assertNotNull(Mahasiswa::find($m->id));

        $this->actingAs($this->staf('superadmin', '900000001'))->delete("/admin/mahasiswa/delete/{$m->id}")->assertOk();
        $this->assertNull(Mahasiswa::find($m->id));
        $this->assertNull($u->fresh()->password);
    }

    public function test_verif_hanya_untuk_yang_masih_terdaftar(): void
    {
        $this->mahasiswa('voted');
        $m = Mahasiswa::first();
        $this->actingAs($this->staf('admin'))->put("/admin/mahasiswa/verif/{$m->id}")->assertStatus(422);
        $this->assertSame('voted', $m->fresh()->status);
    }

    public function test_tombol_di_daftar_mahasiswa_sesuai_peran(): void
    {
        $this->mahasiswa('terverifikasi');

        $this->actingAs($this->staf('sekre', '999999998'))->get('/admin/mahasiswa/data')
            ->assertDontSee('btn-batal-verif', false)->assertDontSee('btn-reset-sandi', false);
        $this->actingAs($this->staf('admin'))->get('/admin/mahasiswa/data')
            ->assertDontSee('btn-batal-verif', false)->assertSee('btn-reset-sandi', false);
        $this->actingAs($this->staf('superadmin', '900000001'))->get('/admin/mahasiswa/data')
            ->assertSee('btn-batal-verif', false)->assertSee('btn-reset-sandi', false);
    }

    public function test_tombol_aksi_dibungkus_wadah_berjarak_dan_status_jelas(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $this->mahasiswa('voted', '2023551006');
        $this->mahasiswa('terdaftar', '2023551007');
        $this->calon();

        $this->actingAs($this->staf('admin'))->get('/admin/mahasiswa/data')
            ->assertSee('<div class="aksi">', false)
            ->assertDontSee('class="tengah"', false)
            ->assertSee('Terverifikasi')->assertSee('Sudah memilih');
        $this->actingAs($this->staf('superadmin', '900000001'))->get('/admin/calon')
            ->assertSee('class="aksi"', false);
    }

    public function test_admin_mereset_sandi_pemilih_menjadi_0000(): void
    {
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $m = Mahasiswa::first();

        $this->actingAs($this->staf('sekre', '999999998'))->put("/admin/mahasiswa/reset-sandi/{$m->id}")->assertForbidden();
        $this->assertFalse(Auth::validate(['nim' => '2023551005', 'password' => '0000']));

        $this->actingAs($this->staf('admin'))->put("/admin/mahasiswa/reset-sandi/{$m->id}")->assertOk();
        $this->assertTrue(Auth::validate(['nim' => '2023551005', 'password' => '0000']));
        $this->assertSame('terverifikasi', $m->fresh()->status);
        $this->assertSame($u->id, $m->fresh()->user_id);
    }

    public function test_reset_sandi_tidak_berlaku_untuk_akun_panitia(): void
    {
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $u->roles()->sync([Role::where('name', 'admin')->value('id')]); // pemilih yang dinaikkan jadi admin
        $m = Mahasiswa::first();

        $this->actingAs($this->staf('admin'))->put("/admin/mahasiswa/reset-sandi/{$m->id}")->assertStatus(422);
        $this->assertFalse(Auth::validate(['nim' => '2023551005', 'password' => '0000']));
    }

    public function test_superadmin_juga_bisa_mereset_suara(): void
    {
        $this->mahasiswa('voted');
        $m = Mahasiswa::first();
        Suara::create(['mahasiswa_id' => $m->id, 'calon_id' => $this->calon()->id]);

        $this->actingAs($this->staf('superadmin', '900000001'))->delete("/admin/absen/reset/{$m->id}")->assertRedirect('admin/absen');
        $this->assertSame(0, Suara::count());
    }

    public function test_peran_superadmin_tidak_bisa_diberikan_lewat_halaman_role(): void
    {
        $u = $this->mahasiswa('terverifikasi');
        $sa = Role::where('name', 'superadmin')->value('id');
        $this->assertNotNull($sa);

        foreach (['admin' => '999999999', 'superadmin' => '900000001'] as $peran => $nim) {
            $this->actingAs($this->staf($peran, $nim));
            $this->get('/admin/role')->assertOk()->assertDontSee('>superadmin<', false);
            $this->put("/admin/role/update/{$u->id}", ['role_id' => $sa])->assertSessionHasErrors('role_id');
            $this->assertFalse($u->fresh()->hasRole('superadmin'));
        }
    }

    public function test_seeder_staf_menerima_peran_superadmin(): void
    {
        $berkas = tempnam(sys_get_temp_dir(), 'staf');
        file_put_contents($berkas, "nim,nama,peran,sandi\n900000001,Super Admin,superadmin,rahasia-panjang\n");
        (new StafSeeder($berkas))->run();
        unlink($berkas);

        $this->assertTrue(\App\Models\User::where('nim', '900000001')->first()->hasRole('superadmin'));
    }

    public function test_perintah_musma_admin_menerima_peran_superadmin(): void
    {
        $this->artisan('musma:admin', ['nim' => '900000001', '--role' => 'superadmin'])
            ->expectsQuestion('Sandi baru (minimal 8 karakter)', 'rahasia-panjang')
            ->expectsQuestion('Ulangi sandi', 'rahasia-panjang')
            ->assertSuccessful();

        $this->assertTrue(\App\Models\User::where('nim', '900000001')->first()->hasRole('superadmin'));
    }

    public function test_halaman_bantuan_mengarah_ke_contact_person_gilang_dan_ditautkan_dari_login_dan_daftar(): void
    {
        $this->get('/bantuan')->assertOk()
            ->assertSee('https://wa.me/6287754557532', false)
            ->assertSee('Contact Person')
            ->assertSee('Gilang Pradipta')
            ->assertDontSee('t.me/', false)
            ->assertDontSee('I_KOMANG_DHIKA_PRABASWARA')
            ->assertDontSee('tahun lalu');
        $this->get('/login')->assertSee(url('bantuan'), false);
        $this->get('/register')->assertSee(url('bantuan'), false);
    }

    public function test_kontak_footer_menyebut_gilang_pradipta_dan_lupa_password_di_bawahnya(): void
    {
        $this->get('/')->assertSee('Gilang Pradipta')->assertSee('+62 877-5455-7532')
            ->assertSee('Kontak: Gilang Pradipta (+62 877-5455-7532)<br>', false)
            ->assertSeeInOrder(['Gilang Pradipta', 'Lupa password?']);
    }

    public function test_register_memakai_kalimat_ketik_ulang_password(): void
    {
        $this->get('/register')->assertSee('Ketik ulang password')->assertDontSee('Konfirmasi');
        $this->post('/register', ['register_nim' => '2023551005', 'register_password' => 'abcd', 'password_confirmation' => 'abce'])
            ->assertSessionHasErrors(['password_confirmation' => 'Ketik ulang password tidak cocok']);
    }
}
