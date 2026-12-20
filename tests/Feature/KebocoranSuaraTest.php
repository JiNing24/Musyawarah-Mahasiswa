<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Suara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RuteLaravel;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dasar;
use Tests\TestCase;

/**
 * Jaminan hitungan suara dan data pemilih tidak bisa dipanggil orang luar (mis. lewat Inspect/console).
 * Tes menyapu SEMUA rute: rute baru yang lupa dikunci akan langsung membuat tes ini gagal.
 */
class KebocoranSuaraTest extends TestCase
{
    use RefreshDatabase, Dasar;

    /** Rute yang memang boleh dibuka tanpa login. */
    private const PUBLIK = ['/', 'bantuan', 'login', 'register', 'register/fetch', 'visi-misi', 'up'];

    /** Rute khusus pemilih yang sudah login (bukan panitia). */
    private const PEMILIH = ['vote', 'logout', 'ganti-sandi'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    /** @return array<int, array{0: string, 1: string}> [metode, alamat] semua rute aplikasi, parameter diisi 1 */
    private function semuaRute(): array
    {
        $hasil = [];
        foreach (Route::getRoutes() as $r) {
            /** @var RuteLaravel $r */
            $alamat = preg_replace('/\{[^}]+\}/', '1', $r->uri());
            foreach (array_diff($r->methods(), ['HEAD']) as $m) {
                $hasil[] = [$m, $alamat === '/' ? '/' : '/'.$alamat, $r->uri()];
            }
        }

        return $hasil;
    }

    private function siapkanSuara(): void
    {
        $calon = $this->calon();
        foreach (['2023551005', '2023551006'] as $nim) {
            $this->mahasiswa('voted', $nim);
            Suara::create(['mahasiswa_id' => Mahasiswa::latest('id')->value('id'), 'calon_id' => $calon->id]);
        }
    }

    public function test_tamu_tanpa_login_ditolak_di_semua_rute_selain_publik(): void
    {
        $this->siapkanSuara();
        foreach ($this->semuaRute() as [$metode, $alamat, $uri]) {
            if (in_array($uri, self::PUBLIK, true)) {
                continue;
            }
            $status = $this->call($metode, $alamat)->getStatusCode();
            $this->assertContains($status, [302, 401, 403, 404, 405], "{$metode} {$alamat} terbuka untuk tamu (status {$status})");
            if ($status === 302) {
                $this->call($metode, $alamat)->assertRedirect('/login');
            }
        }
    }

    public function test_pemilih_ditolak_di_semua_rute_panitia(): void
    {
        $this->siapkanSuara();
        $pemilih = $this->mahasiswa('terverifikasi', '2023551007');

        foreach ($this->semuaRute() as [$metode, $alamat, $uri]) {
            if (in_array($uri, [...self::PUBLIK, ...self::PEMILIH], true)) {
                continue;
            }
            $status = $this->actingAs($pemilih)->call($metode, $alamat)->getStatusCode();
            $this->assertContains($status, [403, 404, 405], "{$metode} {$alamat} terbuka untuk pemilih (status {$status})");
        }
    }

    public function test_halaman_publik_dan_pemilih_tidak_memuat_hitungan_suara(): void
    {
        $this->siapkanSuara();
        $calon = \App\Models\Calon::first();

        $periksa = function ($res) {
            $res->assertDontSee('prodi_value', false)->assertDontSee('jml_milih', false)->assertDontSee('voted', false);
        };
        $periksa($this->get('/'));
        $periksa($this->post('/visi-misi', ['id' => $calon->id]));
        $periksa($this->actingAs($this->mahasiswa('terverifikasi', '2023551007'))->get('/'));
    }

    public function test_rute_bawaan_penyaji_file_privat_dimatikan_agar_ktm_tidak_bisa_diambil(): void
    {
        $this->assertFalse(Route::has('storage.local'), 'rute /storage/{path} untuk disk privat masih aktif');
        $this->assertFalse(Route::has('storage.local.upload'));

        Storage::disk('local')->put('img/mahasiswa/2023551005.png', 'ISI-KTM-RAHASIA');
        $this->get('/storage/img/mahasiswa/2023551005.png')->assertNotFound()->assertDontSee('ISI-KTM-RAHASIA');
    }
}
