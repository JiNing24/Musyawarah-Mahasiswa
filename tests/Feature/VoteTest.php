<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Suara;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Dasar;
use Tests\TestCase;

class VoteTest extends TestCase
{
    use RefreshDatabase, Dasar;

    private $s1;
    private $b1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
        $this->s1 = $this->calon('SMFT', '2021511001', 'Andi');
        $this->b1 = $this->calon('BPMFT', '2024571007', 'Gita');
        Carbon::setTestNow(Carbon::parse('2026-01-07 09:00:00', 'Asia/Makassar'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function vote($u, ?array $data = null)
    {
        return $this->actingAs($u)->post('/vote', $data ?? ['smft' => $this->s1->id, 'bpmft' => $this->b1->id]);
    }

    public function test_vote_berhasil_menyimpan_dua_suara_dan_status_voted(): void
    {
        $u = $this->mahasiswa();
        $this->vote($u)->assertOk()->assertSee('Vote Disimpan, Terima kasih telah memilih');

        $m = Mahasiswa::where('user_id', $u->id)->first();
        $this->assertSame('voted', $m->status);
        $this->assertSame(2, Suara::where('mahasiswa_id', $m->id)->count());
        $this->assertEqualsCanonicalizing([$this->s1->id, $this->b1->id], Suara::pluck('calon_id')->all());
    }

    public function test_tamu_diminta_login(): void
    {
        $this->post('/vote')->assertRedirect('/login');
    }

    public function test_hanya_pada_7_januari_2026_0600_sampai_1800(): void
    {
        $u = $this->mahasiswa();
        $pesan = 'Vote hanya dapat dilakukan pada tanggal 7 Januari 2026 pukul 06.00 - 18.00';
        foreach (['2026-01-07 05:59:59', '2026-01-07 18:00:01', '2026-01-06 12:00:00', '2026-11-27 10:00:00'] as $waktu) {
            Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Makassar'));
            $this->vote($u)->assertSee($pesan);
        }
        $this->assertSame(0, Suara::count());
        foreach (['2026-01-07 06:00:00' => '2023551011', '2026-01-07 18:00:00' => '2023551012'] as $waktu => $nim) { // batas inklusif
            Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Makassar'));
            $this->vote($this->mahasiswa('terverifikasi', $nim))->assertSee('Vote Disimpan');
        }
    }

    public function test_belum_terverifikasi_ditolak(): void
    {
        $this->vote($this->mahasiswa('terdaftar'))->assertSee('Vote Gagal, Maaf Anda Belum Terverifikasi');
        $this->assertSame(0, Suara::count());
    }

    public function test_akun_tanpa_data_mahasiswa_ditolak(): void
    {
        $this->vote($this->staf())->assertSee('Vote Gagal, Maaf Anda Belum Terverifikasi');
    }

    public function test_tidak_bisa_vote_dua_kali(): void
    {
        $u = $this->mahasiswa();
        $this->vote($u);
        $this->vote($u)->assertSee('Vote Gagal, Anda Sudah Melakukan Vote');
        $this->assertSame(2, Suara::count());
    }

    public function test_harus_memilih_smft_dan_bpmft(): void
    {
        $u = $this->mahasiswa();
        $this->vote($u, ['smft' => $this->s1->id])->assertSee('Silahkan pilih salah satu calon ketua SMFT dan BPMFT');
        $this->vote($u, [])->assertSee('Silahkan pilih salah satu calon ketua SMFT dan BPMFT');
        $this->assertSame('terverifikasi', Mahasiswa::first()->status);
    }

    public function test_calon_tidak_ada_membatalkan_semua_dan_status_tetap(): void
    {
        $u = $this->mahasiswa();
        $this->vote($u, ['smft' => $this->s1->id, 'bpmft' => 99999])->assertSee('Pilihan calon tidak valid');
        $this->assertSame('terverifikasi', Mahasiswa::first()->status);
        $this->assertSame(0, Suara::count());
    }

    public function test_calon_boleh_memilih_calon_lain(): void
    {
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $this->calon('SMFT', '2023551005', 'Budi');

        $this->vote($u)->assertOk()->assertSee('Vote Disimpan, Terima kasih telah memilih');
        $this->assertSame('voted', Mahasiswa::where('user_id', $u->id)->value('status'));
    }

    public function test_calon_tidak_bisa_memilih_dirinya_sendiri(): void
    {
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $diri = $this->calon('BPMFT', '2023551005', 'Budi');

        $this->vote($u, ['smft' => $this->s1->id, 'bpmft' => $diri->id])
            ->assertOk()->assertSee('Vote Gagal, Anda tidak bisa memilih diri sendiri');

        $this->assertSame('terverifikasi', Mahasiswa::where('user_id', $u->id)->value('status'));
        $this->assertSame(0, Suara::count());
    }

    public function test_surat_suara_calon_menonaktifkan_pilihan_dirinya(): void
    {
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $diri = $this->calon('SMFT', '2023551005', 'Budi');

        $html = $this->actingAs($u)->get('/')->assertOk()->assertSee('Ini Anda')->getContent();
        $this->assertMatchesRegularExpression('/<input type="radio" name="smft" value="'.$diri->id.'"[^>]*disabled/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input type="radio" name="smft" value="'.$this->s1->id.'"[^>]*disabled/', $html);
    }
}
