<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Support\Lembar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Halaman verifikasi urut seperti data mahasiswa (NIM) dan rekap jumlah terverifikasi per hari selama registrasi. */
class VerifikasiTerstrukturTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    private function verifPada(User $u, string $tanggal): void
    {
        Mahasiswa::where('user_id', $u->id)->update(['verified_at' => $tanggal]);
    }

    public function test_tabel_dikelompokkan_per_prodi_dan_nim_urut_kecil_ke_besar(): void
    {
        // Sengaja dibuat acak: TI, Elektro, Sipil, angkatan 2026 (NIM 12 digit), Elektro lagi.
        $this->mahasiswa('terdaftar', '2405551010');
        $this->mahasiswa('terverifikasi', '2505541020');
        $this->mahasiswa('terdaftar', '2305511001');
        $this->mahasiswa('terdaftar', '260530411001');
        $this->mahasiswa('voted', '2305541005');

        $html = $this->actingAs($this->staf('admin', '999999999'))->get('/admin/mahasiswa/data')->assertOk()->getContent();

        // Urutan kelompok seperti data mahasiswa (kode prodi): Sipil, ..., Elektro, Teknologi Informasi.
        $posisi = fn ($teks) => strpos($html, $teks);
        $this->assertSame(3, substr_count($html, 'class="grup-prodi"'));
        $this->assertLessThan($posisi('>Teknik Elektro<'), $posisi('>Teknik Sipil<'));
        $this->assertLessThan($posisi('>Teknologi Informasi<'), $posisi('>Teknik Elektro<'));
        // Di dalam Teknik Elektro: NIM kecil ke besar, angkatan 2026 (12 digit) paling akhir.
        $this->assertLessThan($posisi('2505541020'), $posisi('2305541005'));
        $this->assertLessThan($posisi('260530411001'), $posisi('2505541020'));
        $this->assertStringContainsString('3 pendaftar', $html);
        $this->assertStringContainsString('3 pendaftar · 1 belum dicek', $html);
    }

    public function test_rekap_berisi_tiap_hari_registrasi_31_desember_sampai_4_januari(): void
    {
        $a = $this->mahasiswa('terverifikasi', '2505541020');
        $b = $this->mahasiswa('voted', '2305541005');          // sudah memilih, tetap dihitung di hari verifikasinya
        $c = $this->mahasiswa('terverifikasi', '2405551010');
        $d = $this->mahasiswa('terverifikasi', '2305511001');  // diverifikasi di luar masa registrasi
        $this->mahasiswa('terdaftar', '2305511002');           // belum diverifikasi
        $this->verifPada($a, '2026-12-31');
        $this->verifPada($b, '2026-12-31');
        $this->verifPada($c, '2027-01-02');
        $this->verifPada($d, '2027-01-05');
        config(['musma.registrasi_mulai' => '2026-12-31 00:00:00', 'musma.registrasi_tutup' => '2027-01-04 23:59:59']);

        $r = $this->actingAs($this->staf('sekre', '999999998'))->get('/admin/mahasiswa/ekspor-harian')->assertOk();
        $this->assertMatchesRegularExpression('/filename="?rekap-verifikasi-\d{8}-\d{4}\.xlsx/', $r->headers->get('content-disposition'));

        $jalur = tempnam(sys_get_temp_dir(), 'rekap');
        file_put_contents($jalur, $r->getContent());
        $sel = Lembar::selDariXlsx($jalur);
        $jumlah = fn ($hari) => $sel[array_search($hari, $sel) + 1];

        // Setiap hari registrasi tampil (00.00-23.59), termasuk yang nol; hari di luar masa registrasi ikut bila ada verifikasi.
        $this->assertSame('2', $jumlah('Kamis, 31 Desember 2026'));
        $this->assertSame('0', $jumlah('Jumat, 1 Januari 2027'));
        $this->assertSame('1', $jumlah('Sabtu, 2 Januari 2027'));
        $this->assertSame('0', $jumlah('Minggu, 3 Januari 2027'));
        $this->assertSame('0', $jumlah('Senin, 4 Januari 2027'));
        $this->assertSame('1', $jumlah('Selasa, 5 Januari 2027'));
        $this->assertSame('4', $jumlah('Total'));
        // Rincian: semua yang terverifikasi, tidak memuat yang belum diverifikasi.
        foreach (['2505541020', '2305541005', '2405551010', '2305511001'] as $nim) {
            $this->assertContains($nim, $sel);
        }
        $this->assertNotContains('2305511002', $sel);
    }

    public function test_ekspor_harian_untuk_superadmin_admin_sekre_saja(): void
    {
        foreach (['superadmin' => '900000001', 'admin' => '999999999', 'sekre' => '999999998'] as $peran => $nim) {
            $this->actingAs($this->staf($peran, $nim))->get('/admin/mahasiswa/ekspor-harian')->assertOk();
        }
        $this->actingAs($this->mahasiswa('terverifikasi', '2505541020'))
            ->get('/admin/mahasiswa/ekspor-harian')->assertForbidden();
    }

    public function test_tombol_ekspor_harian_tampil_untuk_panitia(): void
    {
        $this->actingAs($this->staf('sekre', '999999998'))->get('/admin/mahasiswa')
            ->assertSee('Ekspor rekap verifikasi')->assertDontSee('type="date"', false);
    }
}
