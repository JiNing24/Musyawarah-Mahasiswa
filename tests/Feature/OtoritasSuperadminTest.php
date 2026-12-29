<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Suara;
use App\Support\Lembar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\BuatXlsx;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Superadmin memverifikasi tanpa bergantung pada admin: verifikasi massal, impor daftar NIM, ekspor pemilih. */
class OtoritasSuperadminTest extends TestCase
{
    use RefreshDatabase, Dasar, BuatXlsx;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    private function idMhs(User $u): int
    {
        return Mahasiswa::where('user_id', $u->id)->value('id');
    }

    private function statusMhs(User $u): string
    {
        return Mahasiswa::where('user_id', $u->id)->value('status');
    }

    public function test_superadmin_memverifikasi_banyak_sekaligus(): void
    {
        $a = $this->mahasiswa('terdaftar', '2023551001');
        $b = $this->mahasiswa('terdaftar', '2023551002');
        $c = $this->mahasiswa('terdaftar', '2023551003');
        $v = $this->mahasiswa('voted', '2023551004');

        $ids = array_map(fn ($u) => $this->idMhs($u), [$a, $b, $c, $v]);
        $this->actingAs($this->staf('superadmin', '900000001'))
            ->put('/admin/mahasiswa/verif-massal', ['ids' => $ids])
            ->assertOk()->assertSee('3 pendaftar diverifikasi');

        foreach ([$a, $b, $c] as $u) {
            $this->assertSame('terverifikasi', $this->statusMhs($u));
        }
        $this->assertSame('voted', $this->statusMhs($v));
        $this->assertNotNull(Mahasiswa::where('user_id', $a->id)->value('verified_at'));
    }

    public function test_verifikasi_massal_juga_bisa_untuk_yang_ditolak_bila_dicentang(): void
    {
        $a = $this->mahasiswa('terdaftar', '2023551001');
        Mahasiswa::where('user_id', $a->id)->update(['alasan_tolak' => 'Foto buram atau tidak terbaca', 'ditolak_at' => now()]);

        $this->actingAs($this->staf('superadmin', '900000001'))
            ->put('/admin/mahasiswa/verif-massal', ['ids' => [$this->idMhs($a)]])->assertOk();

        $m = Mahasiswa::where('user_id', $a->id)->first();
        $this->assertSame(['terverifikasi', null], [$m->status, $m->alasan_tolak]);
    }

    public function test_admin_dan_sekre_tidak_bisa_verifikasi_massal(): void
    {
        $a = $this->mahasiswa('terdaftar', '2023551001');
        foreach (['admin' => '999999999', 'sekre' => '999999998'] as $peran => $nim) {
            $this->actingAs($this->staf($peran, $nim))
                ->put('/admin/mahasiswa/verif-massal', ['ids' => [$this->idMhs($a)]])->assertForbidden();
        }
        $this->assertSame('terdaftar', $this->statusMhs($a));
    }

    /** Satu pendaftar untuk tiap kemungkinan hasil impor. */
    private function siapkanCampuran(): array
    {
        $cocok = $this->mahasiswa('terdaftar', '2023551001');
        $ditolak = $this->mahasiswa('terdaftar', '2023551002');
        Mahasiswa::where('user_id', $ditolak->id)->update(['alasan_tolak' => 'Nama atau NIM tidak cocok', 'ditolak_at' => now()]);
        $sudah = $this->mahasiswa('terverifikasi', '2023551003');
        $memilih = $this->mahasiswa('voted', '2023551004');
        $this->dpt('2023551005', 'Belum Daftar');

        return compact('cocok', 'ditolak', 'sudah', 'memilih');
    }

    private function csv(string $isi, string $nama = 'daftar.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    public function test_pratinjau_impor_mengelompokkan_tanpa_mengubah_status(): void
    {
        $m = $this->siapkanCampuran();
        $isi = "NIM;Nama\n2023551001;a\n2023551002;b\n2023551003;c\n2023551004;d\n2023551005;e\n2023551999;f\n999999999;staf\n2023551001;ganda\n";

        $r = $this->actingAs($this->staf('superadmin', '900000001'))
            ->postJson('/admin/mahasiswa/impor', ['berkas' => $this->csv($isi)])->assertOk();

        $this->assertSame([['nim' => '2023551001', 'nama' => 'Mhs 2023551001']], $r->json('cocok'));
        $this->assertSame(['2023551005'], $r->json('belum_daftar'));
        $this->assertSame(['2023551999'], $r->json('tidak_dikenal'));
        $this->assertSame(['2023551002', '2023551003', '2023551004'], array_column($r->json('dilewati'), 'nim'));
        $this->assertSame(['Sedang ditolak: Nama atau NIM tidak cocok', 'Sudah terverifikasi', 'Sudah memilih'], array_column($r->json('dilewati'), 'alasan'));
        $this->assertSame('terdaftar', $this->statusMhs($m['cocok']));
    }

    public function test_pratinjau_impor_dari_xlsx(): void
    {
        $this->siapkanCampuran();
        $file = new UploadedFile($this->buatXlsx([['NIM'], [2023551001], ['2023551005']]), 'daftar.xlsx', null, null, true);

        $r = $this->actingAs($this->staf('superadmin', '900000001'))
            ->postJson('/admin/mahasiswa/impor', ['berkas' => $file])->assertOk();

        $this->assertSame(['2023551001'], array_column($r->json('cocok'), 'nim'));
        $this->assertSame(['2023551005'], $r->json('belum_daftar'));
    }

    public function test_konfirmasi_impor_hanya_memverifikasi_yang_masih_layak(): void
    {
        $m = $this->siapkanCampuran();

        $this->actingAs($this->staf('superadmin', '900000001'))
            ->put('/admin/mahasiswa/impor', ['nim' => ['2023551001', '2023551002', '2023551004', '2023551005']])
            ->assertOk()->assertSee('1 pendaftar diverifikasi lewat impor');

        $this->assertSame('terverifikasi', $this->statusMhs($m['cocok']));
        $this->assertSame('terdaftar', $this->statusMhs($m['ditolak']));
        $this->assertSame('voted', $this->statusMhs($m['memilih']));
    }

    public function test_file_tanpa_nim_ditolak_dengan_pesan(): void
    {
        $this->actingAs($this->staf('superadmin', '900000001'))
            ->postJson('/admin/mahasiswa/impor', ['berkas' => $this->csv("Nama\nAndi\n999999999\n")])
            ->assertStatus(422)->assertJsonFragment(['message' => 'Tidak ada NIM 10 digit di file ini.']);
    }

    public function test_file_bukan_xlsx_csv_atau_terlalu_besar_ditolak(): void
    {
        $sa = $this->staf('superadmin', '900000001');
        $this->actingAs($sa)->postJson('/admin/mahasiswa/impor', ['berkas' => UploadedFile::fake()->create('daftar.pdf', 10, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors('berkas');
        $this->actingAs($sa)->postJson('/admin/mahasiswa/impor', ['berkas' => UploadedFile::fake()->create('besar.csv', 2100, 'text/csv')])
            ->assertStatus(422)->assertJsonValidationErrors('berkas');
    }

    public function test_admin_tidak_bisa_impor(): void
    {
        $m = $this->siapkanCampuran();
        $this->actingAs($this->staf('admin', '999999999'));
        $this->postJson('/admin/mahasiswa/impor', ['berkas' => $this->csv("2023551001\n")])->assertForbidden();
        $this->put('/admin/mahasiswa/impor', ['nim' => ['2023551001']])->assertForbidden();
        $this->assertSame('terdaftar', $this->statusMhs($m['cocok']));
    }

    public function test_superadmin_mengekspor_pemilih_tanpa_pilihan_calon(): void
    {
        $m = $this->siapkanCampuran();
        $calon = $this->calon('SMFT', '2021511001', 'Rahasiaku');
        Suara::create(['mahasiswa_id' => $this->idMhs($m['memilih']), 'calon_id' => $calon->id]);

        $r = $this->actingAs($this->staf('superadmin', '900000001'))->get('/admin/mahasiswa/ekspor')->assertOk();
        $this->assertMatchesRegularExpression('/attachment; filename="?pemilih-\d{8}-\d{4}\.xlsx/', $r->headers->get('content-disposition'));

        $jalur = tempnam(sys_get_temp_dir(), 'ekspor');
        file_put_contents($jalur, $r->getContent());
        $sel = Lembar::selDariXlsx($jalur);

        foreach (['No', 'NIM', 'Nama', 'Prodi', 'Status', 'Tanggal daftar', 'Tanggal verifikasi'] as $judul) {
            $this->assertContains($judul, $sel);
        }
        foreach (['2023551001', '2023551002', '2023551003', '2023551004', 'Terdaftar', 'Ditolak', 'Terverifikasi', 'Sudah memilih'] as $isi) {
            $this->assertContains($isi, $sel);
        }
        $this->assertNotContains('2023551005', $sel, 'Yang belum mendaftar tidak termasuk pemilih.');
        $this->assertNotContains('Rahasiaku', $sel);
        $this->assertNotContains('SMFT', $sel);
    }

    public function test_admin_dan_sekre_tidak_bisa_ekspor(): void
    {
        foreach (['admin' => '999999999', 'sekre' => '999999998'] as $peran => $nim) {
            $this->actingAs($this->staf($peran, $nim))->get('/admin/mahasiswa/ekspor')->assertForbidden();
        }
    }

    public function test_superadmin_melihat_alat_dan_kotak_centang_admin_tidak(): void
    {
        $a = $this->mahasiswa('terdaftar', '2023551001');
        $this->mahasiswa('terverifikasi', '2023551003');

        $this->actingAs($this->staf('superadmin', '900000001'));
        $this->get('/admin/mahasiswa')->assertSee('Impor daftar NIM')->assertSee('Ekspor pemilih')->assertSee('Verifikasi yang dipilih');
        $baris = $this->get('/admin/mahasiswa/data')->getContent();
        $this->assertSame(1, substr_count($baris, 'name="pilih[]"'), 'Kotak centang hanya di baris yang belum diverifikasi.');
        $this->assertStringContainsString('value="'.$this->idMhs($a).'"', $baris);

        $this->actingAs($this->staf('admin', '999999999'));
        $this->get('/admin/mahasiswa')->assertDontSee('Impor daftar NIM')->assertDontSee('Ekspor pemilih')->assertDontSee('Verifikasi yang dipilih');
        $this->assertStringNotContainsString('name="pilih[]"', $this->get('/admin/mahasiswa/data')->getContent());
    }
}
