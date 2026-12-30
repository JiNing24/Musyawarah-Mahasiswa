<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Mahasiswa;
use App\Models\Role;
use App\Models\Role_model;
use App\Models\Suara;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dasar;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    public function test_akses_halaman_admin_hanya_admin_dan_sekre(): void
    {
        $get = ['/admin', '/admin/role', '/admin/calon', '/admin/calon/create', '/admin/mahasiswa', '/admin/mahasiswa/data', '/admin/absen'];
        $mhs = $this->mahasiswa();
        foreach ($get as $p) {
            $this->get($p)->assertRedirect('/login');
        }
        foreach ($get as $p) {
            $this->actingAs($mhs)->get($p)->assertForbidden();
        }
        auth()->logout();
        foreach (['admin' => '999999999', 'sekre' => '999999998'] as $role => $nim) {
            $u = $this->staf($role, $nim);
            foreach ($get as $p) {
                // peran: admin saja; tambah calon: superadmin saja
                $diharapkan = (($p === '/admin/role' && $role === 'sekre') || $p === '/admin/calon/create') ? 403 : 200;
                $this->actingAs($u)->get($p)->assertStatus($diharapkan);
            }
        }
    }

    public function test_aksi_tulis_admin_juga_dijaga_peran(): void
    {
        $m = $this->mahasiswa('terdaftar');
        $mhs = Mahasiswa::first();
        $calon = $this->calon();
        $this->actingAs($this->mahasiswa('terdaftar', '2023551077'));
        $this->put("/admin/mahasiswa/verif/{$mhs->id}")->assertForbidden();
        $this->delete("/admin/mahasiswa/delete/{$mhs->id}")->assertForbidden();
        $this->delete("/admin/calon/delete/{$calon->id}")->assertForbidden();
        $this->post('/admin/calon/store', [])->assertForbidden();
        $this->delete("/admin/absen/reset/{$mhs->id}")->assertForbidden();
        $this->assertSame('terdaftar', $mhs->fresh()->status);
    }

    public function test_verif_mengubah_status_dan_tanggal(): void
    {
        $this->mahasiswa('terdaftar');
        $m = Mahasiswa::first();
        $this->actingAs($this->staf('sekre'))->put("/admin/mahasiswa/verif/{$m->id}")->assertOk();
        $m->refresh();
        $this->assertSame('terverifikasi', $m->status);
        $this->assertSame(now()->toDateString(), substr((string) $m->verified_at, 0, 10));
    }

    public function test_daftar_mahasiswa_urut_nim_dan_aman_dari_html(): void
    {
        $a = $this->mahasiswa('terverifikasi', '2023551005');
        $b = $this->mahasiswa('terdaftar', '2023551006');
        $b->update(['name' => '<script>x</script>']);
        $html = $this->actingAs($this->staf())->get('/admin/mahasiswa/data')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, '2023551006'), strpos($html, '2023551005'), 'NIM kecil ke besar');
        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertStringContainsString('btn-open-verif', $html);
    }

    public function test_hapus_pendaftaran_mengosongkan_password_dan_peran_agar_bisa_daftar_ulang(): void
    {
        $u = $this->mahasiswa('terdaftar');
        $m = Mahasiswa::first();
        Storage::disk('local')->assertExists($m->file_url);

        $this->actingAs($this->staf())->delete("/admin/mahasiswa/delete/{$m->id}")->assertOk();

        $this->assertNull($u->fresh()->password);
        $this->assertSame(0, Mahasiswa::count());
        $this->assertNull(Role_model::find($u->id));
        Storage::disk('local')->assertMissing('img/mahasiswa/2023551005.png');
        $this->assertNotNull(User::where('nim', '2023551005')->first(), 'baris DPT tetap ada');
    }

    public function test_dokumen_hanya_dilihat_staf(): void
    {
        $this->mahasiswa('terdaftar');
        $m = Mahasiswa::first();
        $this->get("/admin/mahasiswa/berkas/{$m->id}")->assertRedirect('/login');
        $this->actingAs($this->mahasiswa('terdaftar', '2023551077'))->get("/admin/mahasiswa/berkas/{$m->id}")->assertForbidden();
        $this->actingAs($this->staf())->get("/admin/mahasiswa/berkas/{$m->id}")->assertOk();
    }

    public function test_absen_menampilkan_pilihan_per_mahasiswa(): void
    {
        $this->mahasiswa('voted');
        $m = Mahasiswa::first();
        $s = $this->calon('SMFT', '2021511001', 'Andi');
        $b = $this->calon('BPMFT', '2024571007', 'Gita');
        Suara::create(['mahasiswa_id' => $m->id, 'calon_id' => $s->id]);
        Suara::create(['mahasiswa_id' => $m->id, 'calon_id' => $b->id]);

        $this->actingAs($this->staf())->get('/admin/absen')->assertOk()->assertSee('2023551005')->assertSee('Andi')->assertSee('Gita');
    }

    public function test_reset_absen_hanya_oleh_admin(): void
    {
        $this->mahasiswa('voted');
        $m = Mahasiswa::first();
        $s = $this->calon('SMFT');
        Suara::create(['mahasiswa_id' => $m->id, 'calon_id' => $s->id]);

        $this->actingAs($this->staf('sekre', '999999998'))->delete("/admin/absen/reset/{$m->id}");
        $this->assertSame('voted', $m->fresh()->status);
        $this->assertSame(1, Suara::count());

        $this->actingAs($this->staf('admin'))->delete("/admin/absen/reset/{$m->id}")->assertRedirect('admin/absen');
        $this->assertSame('terverifikasi', $m->fresh()->status);
        $this->assertSame(0, Suara::count());
    }

    public function test_calon_tambah_ubah_hapus_dengan_foto(): void
    {
        $admin = $this->staf('superadmin', '900000001');
        $this->dpt('2021511001', 'Andi Pratama');

        $this->actingAs($admin)->post('/admin/calon/store', [
            'nim' => '2021511001', 'nama_panggilan' => 'Andi', 'visi' => 'V', 'misi' => 'M', 'jenis_calon' => 'SMFT',
            'photo_url' => UploadedFile::fake()->image('a.png'),
        ])->assertRedirect('admin/calon');
        $c = Calon::first();
        $this->assertSame('SMFT', $c->jenis_calon);
        Storage::disk('public')->assertExists($c->photo_url);
        $this->assertMatchesRegularExpression('#^img/calon/andi-[a-z0-9]{8}\.png$#', $c->photo_url);
        $foto = $c->photo_url;

        $this->put("/admin/calon/update/{$c->id}", [
            'user_id' => $c->user_id, 'nama_panggilan' => 'Andi P', 'visi' => 'V2', 'misi' => 'M2', 'jenis_calon' => 'BPMFT',
        ])->assertRedirect('admin/calon');
        $this->assertSame(['Andi P', 'BPMFT'], [$c->fresh()->nama_panggilan, $c->fresh()->jenis_calon]);

        $this->delete("/admin/calon/delete/{$c->id}")->assertRedirect('/admin/calon');
        $this->assertSame(0, Calon::count());
        Storage::disk('public')->assertMissing($foto);
    }

    public function test_calon_dengan_nim_tak_dikenal_atau_berkas_bukan_gambar_ditolak(): void
    {
        $this->actingAs($this->staf('superadmin', '900000001'));
        $dasar = ['nama_panggilan' => 'X', 'visi' => 'V', 'misi' => 'M', 'jenis_calon' => 'SMFT'];
        $this->post('/admin/calon/store', $dasar + ['nim' => '0000000000', 'photo_url' => UploadedFile::fake()->image('a.png')])->assertSessionHasErrors('nim');
        $this->dpt('2021511001');
        $this->post('/admin/calon/store', $dasar + ['nim' => '2021511001', 'photo_url' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertSessionHasErrors('photo_url');
        $this->assertSame(0, Calon::count());
    }

    public function test_pencarian_nim_calon_dan_visi_misi(): void
    {
        $this->dpt('2021511001', 'Andi Pratama');
        $this->actingAs($this->staf())->post('/calon/fetch', ['query' => '2021511001'])->assertSee('2021511001 - Andi Pratama', false);

        $c = $this->calon();
        $c->update(['visi' => '<b>Visi</b> satu', 'misi' => "baris1\nbaris2"]);
        $r = $this->post('/visi-misi', ['id' => $c->id])->assertOk();
        $r->assertSee('VISI')->assertSee('MISI')->assertDontSee('<b>Visi</b>', false)->assertSee('&lt;b&gt;Visi&lt;/b&gt; satu', false)->assertSee('baris1<br />', false);
    }

    public function test_role_halaman_dan_ubah_role(): void
    {
        $u = $this->mahasiswa();
        $sekre = Role::where('name', 'sekre')->first();
        $admin = $this->staf();

        $this->actingAs($admin)->get('/admin/role')->assertOk()->assertSee('2023551005');
        $this->put("/admin/role/update/{$u->id}", ['role_id' => $sekre->id])->assertOk();
        $this->assertTrue($u->fresh()->hasRole('sekre'));
        $this->assertFalse($u->fresh()->hasRole('mahasiswa'));
    }

    public function test_dashboard_menghitung_suara_dan_pemilih(): void
    {
        $this->mahasiswa('voted', '2023551005');
        $this->mahasiswa('terverifikasi', '2023551006');
        $m = Mahasiswa::where('status', 'voted')->first();
        $s = $this->calon('SMFT', '2021511001', 'Andi');
        $b = $this->calon('BPMFT', '2024571007', 'Gita');
        Suara::create(['mahasiswa_id' => $m->id, 'calon_id' => $s->id]);
        Suara::create(['mahasiswa_id' => $m->id, 'calon_id' => $b->id]);

        $r = $this->actingAs($this->staf())->get('/admin')->assertOk();
        $this->assertSame(1, $r->viewData('data')['jml_milih']);
        $this->assertSame(1, $r->viewData('data')['jml_golput']);
        $this->assertSame(1, (int) $r->viewData('data')['smft']->first()->voted);
    }

    public function test_chart_json_per_prodi_butuh_login(): void
    {
        $m = $this->mahasiswa('voted');
        $s = $this->calon('SMFT', '2021511001', 'Andi');
        Suara::create(['mahasiswa_id' => Mahasiswa::first()->id, 'calon_id' => $s->id]);

        $this->get('/chart')->assertRedirect('/login');
        $this->actingAs($m)->get('/chart')->assertForbidden();
        $json = $this->actingAs($this->staf())->get('/chart')->assertOk()->json();
        $prodis = $json['SMFT']['Andi']['prodis'];
        $this->assertSame(count($prodis), count(array_unique($prodis)), 'nama prodi tidak berulang');
        $this->assertCount(7, $prodis);
        $idx = array_search('Teknologi Informasi', $prodis);
        $this->assertSame(1, $json['SMFT']['Andi']['prodi_value'][$idx]);
    }

    public function test_pesan_validasi_calon_berbahasa_indonesia_bukan_kunci_mentah(): void
    {
        $this->actingAs($this->staf('superadmin', '900000001'));
        $this->from('/admin/calon/create')->post('/admin/calon/store', [
            'nim' => '222222222', 'nama_panggilan' => '', 'visi' => 'V', 'misi' => 'M', 'jenis_calon' => 'X',
            'photo_url' => \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 5, 'application/pdf'),
        ])->assertSessionHasErrors([
            'nim' => 'NIM tidak ditemukan di DPT. Calon harus mahasiswa yang terdaftar di DPT.',
            'nama_panggilan' => 'Nama panggilan wajib diisi.',
            'jenis_calon' => 'Jenis calon yang dipilih tidak valid.',
            'photo_url' => 'Foto calon harus berupa gambar.',
        ]);
        foreach (session('errors')->all() as $pesan) {
            $this->assertStringNotContainsString('validation.', $pesan);
        }
    }

    public function test_menu_aktif_mengikuti_halaman_dan_label_role_berbahasa_indonesia(): void
    {
        $this->mahasiswa('voted', '2023551005');
        $this->actingAs($this->staf('superadmin', '900000001'));

        $calon = $this->get('/admin/calon')->assertOk()->getContent();
        $this->assertStringContainsString('class="aktif">Calon</a>', $calon);
        $this->assertStringNotContainsString('class="aktif">Dashboard</a>', $calon);

        $this->get('/admin/role')->assertOk()->assertSee('Tanggal verifikasi')->assertSee('Sudah memilih')->assertDontSee('Verified At');
    }
}
