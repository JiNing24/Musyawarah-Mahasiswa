<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Mahasiswa;
use App\Models\Suara;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Bug alur yang ditemukan saat audit: tidak boleh error 500 atau menampilkan data salah. */
class AlurTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    private function sudahVote(): array
    {
        $this->mahasiswa('voted');
        $m = Mahasiswa::first();
        $c = $this->calon();
        Suara::create(['mahasiswa_id' => $m->id, 'calon_id' => $c->id]);

        return [$m, $c];
    }

    public function test_prodi_di_daftar_mahasiswa_sesuai_nim(): void
    {
        $this->mahasiswa('terdaftar', '2022531003'); // 531 = Teknik Mesin
        $this->mahasiswa('terdaftar', '260530911001'); // 30911 = Teknologi Informasi (NIM 12 digit)
        $html = $this->actingAs($this->staf())->get('/admin/mahasiswa/data')->getContent();
        $this->assertStringContainsString('Teknik Mesin', $html);
        $this->assertStringContainsString('Teknologi Informasi', $html);
        $this->assertStringNotContainsString('Teknik Industri', $html);
        $this->assertStringNotContainsString('Tidak Diketahui', $html);
    }

    public function test_status_belum_memilih_bukan_golput(): void
    {
        $this->mahasiswa('terverifikasi');
        $this->actingAs($this->staf())->get('/admin/mahasiswa/data')->assertSee('Belum memilih')->assertDontSee('Golput');
    }

    public function test_hapus_mahasiswa_yang_sudah_memilih_ditolak_rapi(): void
    {
        [$m] = $this->sudahVote();
        $this->actingAs($this->staf())->delete("/admin/mahasiswa/delete/{$m->id}")
            ->assertStatus(422)->assertSee('sudah memilih');
        $this->assertSame(1, Mahasiswa::count());
        $this->assertSame(1, Suara::count());
    }

    public function test_hapus_calon_yang_sudah_punya_suara_ditolak_rapi(): void
    {
        [, $c] = $this->sudahVote();
        $this->actingAs($this->staf())->from('/admin/calon')->delete("/admin/calon/delete/{$c->id}")
            ->assertRedirect('/admin/calon')->assertSessionHasErrors('calon');
        $this->assertSame(1, Calon::count());
    }

    public function test_dua_calon_nama_panggilan_sama_tidak_saling_menimpa_foto(): void
    {
        $this->actingAs($this->staf());
        $this->dpt('2021511001');
        $this->dpt('2021521002');
        foreach (['2021511001' => 'SMFT', '2021521002' => 'BPMFT'] as $nim => $jenis) {
            $this->post('/admin/calon/store', ['nim' => $nim, 'nama_panggilan' => 'Andi', 'visi' => 'v', 'misi' => 'm',
                'jenis_calon' => $jenis, 'photo_url' => UploadedFile::fake()->image('a.png')]);
        }
        [$a, $b] = Calon::orderBy('id')->get()->all();
        $this->assertNotSame($a->photo_url, $b->photo_url);
        $this->delete("/admin/calon/delete/{$a->id}");
        Storage::disk('public')->assertExists($b->photo_url);
    }

    public function test_reset_absen_oleh_sekre_dapat_403_bukan_halaman_kosong(): void
    {
        [$m] = $this->sudahVote();
        $this->actingAs($this->staf('sekre', '999999998'))->delete("/admin/absen/reset/{$m->id}")->assertForbidden();
    }

    public function test_satu_akun_hanya_satu_pendaftaran(): void
    {
        $u = $this->mahasiswa('terdaftar');
        $this->expectException(UniqueConstraintViolationException::class);
        (new Mahasiswa())->forceFill(['user_id' => $u->id, 'status' => 'terdaftar', 'file_url' => 'x'])->save();
    }

    public function test_halaman_error_berbahasa_indonesia(): void
    {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->actingAs($this->mahasiswa())->get('/admin')->assertForbidden()->assertSee('tidak punya akses');
    }

    public function test_admin_bisa_menghapus_yang_sudah_terverifikasi_tetapi_sekre_tidak(): void
    {
        $u = $this->mahasiswa('terverifikasi');
        $m = Mahasiswa::first();

        // tombol Hapus hanya untuk admin
        $this->actingAs($this->staf('admin'))->get('/admin/mahasiswa/data')->assertSee('btn-open-delete', false);
        $sekre = $this->staf('sekre', '999999998');
        $this->actingAs($sekre)->get('/admin/mahasiswa/data')->assertDontSee('btn-open-delete', false);

        // sekre ditolak walau mencoba lewat alamat langsung
        $this->actingAs($sekre)->delete("/admin/mahasiswa/delete/{$m->id}")->assertForbidden();
        $this->assertSame(1, Mahasiswa::count());

        // admin berhasil; NIM kembali ke DPT
        $this->actingAs(\App\Models\User::where('nim', '999999999')->first())->delete("/admin/mahasiswa/delete/{$m->id}")->assertOk();
        $this->assertSame(0, Mahasiswa::count());
        $this->assertNull($u->fresh()->password);
    }

    public function test_sekre_tetap_bisa_menghapus_pendaftar_yang_belum_diverifikasi(): void
    {
        $this->mahasiswa('terdaftar');
        $m = Mahasiswa::first();
        $this->actingAs($this->staf('sekre', '999999998'))->get('/admin/mahasiswa/data')->assertSee('btn-open-delete', false);
        $this->delete("/admin/mahasiswa/delete/{$m->id}")->assertOk();
        $this->assertSame(0, Mahasiswa::count());
    }
}
