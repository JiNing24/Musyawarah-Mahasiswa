<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Tolak pendaftaran dengan alasan; mahasiswa melihat alasannya dan mengunggah ulang dokumen tanpa daftar ulang. */
class PenolakanTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    private function tolak(Mahasiswa $m, ?string $alasan = 'Foto buram atau tidak terbaca')
    {
        return $this->putJson("/admin/mahasiswa/tolak/{$m->id}", $alasan === null ? [] : ['alasan' => $alasan]);
    }

    public function test_admin_dan_sekre_menolak_dengan_alasan_status_tetap_terdaftar(): void
    {
        $u = $this->mahasiswa('terdaftar', '2023551005');
        $m = Mahasiswa::first();

        $this->actingAs($this->staf('sekre', '999999998'));
        $this->tolak($m)->assertOk();
        $m->refresh();
        $this->assertSame(['terdaftar', 'Foto buram atau tidak terbaca'], [$m->status, $m->alasan_tolak]);
        $this->assertNotNull($m->ditolak_at);
        $this->assertNotNull($u->fresh()->password, 'akun dan password tetap ada');

        $this->actingAs($this->staf('admin'));
        $this->tolak($m, 'Nama atau NIM tidak cocok')->assertOk();
        $this->assertSame('Nama atau NIM tidak cocok', $m->fresh()->alasan_tolak, 'alasan bisa diperbarui');
    }

    public function test_menolak_wajib_beralasan_dan_hanya_untuk_yang_belum_diverifikasi(): void
    {
        $this->mahasiswa('terdaftar', '2023551005');
        $this->mahasiswa('terverifikasi', '2023551006');
        $this->mahasiswa('voted', '2023551007');
        [$a, $b, $c] = Mahasiswa::orderBy('id')->get()->all();

        $this->actingAs($this->staf('admin'));
        $this->tolak($a, null)->assertStatus(422)->assertJsonValidationErrors('alasan');
        $this->tolak($a, str_repeat('x', 201))->assertStatus(422);
        $this->tolak($b)->assertStatus(422);
        $this->tolak($c)->assertStatus(422);
        $this->assertNull($a->fresh()->alasan_tolak);
        $this->assertSame(['terverifikasi', 'voted'], [$b->fresh()->status, $c->fresh()->status]);
    }

    public function test_pemilih_dan_tamu_tidak_bisa_menolak(): void
    {
        $this->mahasiswa('terdaftar', '2023551005');
        $m = Mahasiswa::first();

        $this->tolak($m)->assertUnauthorized();
        $this->actingAs($this->mahasiswa('terverifikasi', '2023551006'));
        $this->tolak($m)->assertForbidden();
        $this->assertNull($m->fresh()->alasan_tolak);
    }

    public function test_daftar_admin_tombol_tolak_label_ditolak_dan_urutan(): void
    {
        $this->mahasiswa('terdaftar', '2023551005');
        $this->mahasiswa('terdaftar', '2023551006');
        $ditolak = Mahasiswa::orderBy('id')->first();
        $ditolak->forceFill(['alasan_tolak' => 'Bukan KTM/KRM/UKT', 'ditolak_at' => now()])->save();

        $admin = $this->staf('admin');
        $html = $this->actingAs($admin)->get('/admin/mahasiswa/data')
            ->assertSee('btn-tolak', false)
            ->assertDontSee('btn-open-delete', false)
            ->assertSee('Ditolak: Bukan KTM/KRM/UKT')
            ->getContent();
        // Urutan mengikuti data mahasiswa (NIM kecil ke besar), bukan status.
        $this->assertLessThan(strpos($html, '2023551006'), strpos($html, '2023551005'), 'NIM kecil ke besar');

        $this->actingAs($this->staf('superadmin', '900000001'))->get('/admin/mahasiswa/data')->assertSee('btn-open-delete', false);
        $this->actingAs($admin)->get('/admin/mahasiswa')->assertSee('id="dialog-tolak"', false)
            ->assertSee('Foto buram atau tidak terbaca')->assertSee('Dokumen milik orang lain');
    }

    public function test_mahasiswa_yang_ditolak_melihat_alasan_dan_form_unggah_ulang(): void
    {
        $u = $this->mahasiswa('terdaftar', '2023551005');
        Mahasiswa::first()->forceFill(['alasan_tolak' => 'Foto buram atau tidak terbaca', 'ditolak_at' => now()])->save();

        $this->actingAs($u)->get('/')
            ->assertSee('Pendaftaran Anda ditolak')
            ->assertSee('Foto buram atau tidak terbaca')
            ->assertSee('action="'.url('unggah-ulang').'"', false);

        $lain = $this->mahasiswa('terdaftar', '2023551006');
        $this->actingAs($lain)->get('/')->assertDontSee('Pendaftaran Anda ditolak')->assertSee('proses verifikasi');
    }

    public function test_unggah_ulang_mengganti_dokumen_dan_kembali_menunggu_verifikasi(): void
    {
        $u = $this->mahasiswa('terdaftar', '2023551005');
        $m = Mahasiswa::first();
        $m->forceFill(['alasan_tolak' => 'Foto buram atau tidak terbaca', 'ditolak_at' => now()])->save();
        $urlLama = $m->takeimage;
        $this->travel(5)->seconds();

        $this->actingAs($u)->post('/unggah-ulang', ['file_url' => UploadedFile::fake()->image('ktm-baru.jpg')])
            ->assertRedirect('/')->assertSessionHas('status');

        $m->refresh();
        $this->assertNull($m->alasan_tolak);
        $this->assertNull($m->ditolak_at);
        $this->assertSame('terdaftar', $m->status);
        $this->assertSame('img/mahasiswa/2023551005.jpg', $m->file_url);
        Storage::assertExists('img/mahasiswa/2023551005.jpg');
        Storage::assertMissing('img/mahasiswa/2023551005.png');
        $this->assertNotSame($urlLama, $m->takeimage, 'alamat dokumen berubah agar admin tidak melihat gambar lama dari cache');
    }

    public function test_unggah_ulang_divalidasi_dan_hanya_untuk_yang_ditolak(): void
    {
        $u = $this->mahasiswa('terdaftar', '2023551005');
        $this->actingAs($u)->post('/unggah-ulang', ['file_url' => UploadedFile::fake()->image('ktm.jpg')])->assertForbidden();

        Mahasiswa::first()->forceFill(['alasan_tolak' => 'Foto buram atau tidak terbaca'])->save();
        $this->post('/unggah-ulang', ['file_url' => UploadedFile::fake()->create('ktm.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('file_url');
        $this->post('/unggah-ulang', [])->assertSessionHasErrors(['file_url' => 'Foto tidak boleh kosong']);
        $this->assertNotNull(Mahasiswa::first()->alasan_tolak);

        $this->actingAs($this->staf('admin'))->post('/unggah-ulang', ['file_url' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
    }

    public function test_verif_setelah_ditolak_menghapus_alasan(): void
    {
        $this->mahasiswa('terdaftar', '2023551005');
        $m = Mahasiswa::first();
        $m->forceFill(['alasan_tolak' => 'Foto buram atau tidak terbaca', 'ditolak_at' => now()])->save();

        $this->actingAs($this->staf('admin'))->put("/admin/mahasiswa/verif/{$m->id}")->assertOk();
        $m->refresh();
        $this->assertSame('terverifikasi', $m->status);
        $this->assertNull($m->alasan_tolak);
    }

    public function test_unggah_ulang_foto_gagal_terunggah_diberi_pesan_jelas(): void
    {
        $u = $this->mahasiswa('terdaftar', '2023551005');
        Mahasiswa::where('user_id', $u->id)->update(['alasan_tolak' => 'Foto buram atau tidak terbaca', 'ditolak_at' => now()]);
        $gagal = new UploadedFile(UploadedFile::fake()->image('ktm.jpg')->getRealPath(), 'ktm.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);

        $this->actingAs($u)->post('/unggah-ulang', ['file_url' => $gagal])
            ->assertSessionHasErrors(['file_url' => 'Foto KTM gagal diunggah. Ukurannya maksimal 2 MB: foto ulang KTM, atau kirim tangkapan layarnya.']);
    }
}
