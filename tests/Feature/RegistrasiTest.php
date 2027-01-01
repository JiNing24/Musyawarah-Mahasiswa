<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dasar;
use Tests\TestCase;

class RegistrasiTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    private function daftar(array $lebih = [])
    {
        return $this->post('/register', $lebih + [
            'register_nim' => '2023551005', 'register_password' => 'rahasia1', 'password_confirmation' => 'rahasia1',
            'file_url' => UploadedFile::fake()->image('ktm.png'),
        ]);
    }

    public function test_form_daftar_tampil(): void
    {
        $this->get('/register')->assertOk()->assertSee('Buat Akun Baru');
    }

    public function test_fetch_nama_berdasarkan_nim(): void
    {
        $this->dpt('2023551005', 'Eka Wulandari');
        $this->post('/register/fetch', ['query' => '2023551005'])->assertOk()->assertSee('Eka Wulandari');
        $this->post('/register/fetch', ['query' => '1111111111'])->assertOk()->assertSee('Mahasiswa tidak ditemukan');
    }

    public function test_daftar_berhasil_mengisi_password_prodi_status_peran_dan_login(): void
    {
        $u = $this->dpt();
        $this->daftar()->assertRedirect('/');

        $u->refresh();
        $this->assertNotNull($u->password);
        $this->assertTrue(Hash::check('rahasia1', $u->password));
        $this->assertSame('551', \App\Models\Prodi::find($u->prodi_id)?->kode_prodi, 'prodi dari digit ke-5..7 NIM');
        $m = Mahasiswa::where('user_id', $u->id)->first();
        $this->assertSame('terdaftar', $m->status);
        $this->assertTrue($u->hasRole('mahasiswa'));
        $this->assertAuthenticatedAs($u);
        Storage::disk('local')->assertExists('img/mahasiswa/2023551005.png');
        Storage::disk('public')->assertMissing('img/mahasiswa/2023551005.png'); // dokumen privat
    }

    public function test_nim_tidak_di_dpt_ditolak(): void
    {
        $this->daftar()->assertSessionHasErrors('register_nim');
        $this->assertSame(0, Mahasiswa::count());
    }

    public function test_nim_yang_sudah_terdaftar_ditolak(): void
    {
        $this->mahasiswa('terdaftar');
        $this->daftar()->assertSessionHasErrors('register_nim');
        $this->assertSame(1, Mahasiswa::count());
    }

    public function test_prodi_tidak_dikenal_ditolak_tanpa_error_server(): void
    {
        $this->dpt('2023999005');
        $this->daftar(['register_nim' => '2023999005'])->assertSessionHasErrors('register_nim');
        $this->assertNull(User::where('nim', '2023999005')->value('password'));
    }

    public function test_validasi_nim_password_dan_berkas(): void
    {
        $this->dpt();
        $this->daftar(['register_nim' => '123'])->assertSessionHasErrors('register_nim');
        $this->daftar(['register_nim' => '1234567890123'])->assertSessionHasErrors('register_nim');
        $this->daftar(['register_password' => 'abc', 'password_confirmation' => 'abc'])->assertSessionHasErrors('register_password');
        $this->daftar(['password_confirmation' => 'beda1234'])->assertSessionHasErrors('password_confirmation');
        $this->daftar(['file_url' => UploadedFile::fake()->create('ktm.pdf', 10, 'application/pdf')])->assertSessionHasErrors('file_url');
        $this->daftar(['file_url' => UploadedFile::fake()->image('besar.png')->size(2500)])->assertSessionHasErrors('file_url');
        $this->post('/register', ['register_nim' => '2023551005', 'register_password' => 'rahasia1', 'password_confirmation' => 'rahasia1'])->assertSessionHasErrors('file_url');
        $this->assertSame(0, Mahasiswa::count());
    }

    public function test_nim_12_digit_angkatan_2026_bisa_daftar_dengan_kode_prodi_5_digit(): void
    {
        $u = $this->dpt('260530911001', 'Mahasiswa Baru');
        $this->daftar(['register_nim' => '260530911001'])->assertRedirect('/');
        $this->assertSame('Teknologi Informasi', \App\Models\Prodi::find($u->fresh()->prodi_id)->nama_prodi);
        $this->assertAuthenticatedAs($u);
    }

    public function test_seeder_dpt_mengisi_dari_csv_tanpa_menimpa_dan_aman_diulang(): void
    {
        $this->dpt('2023551005', 'Nama Lama');
        $f = tempnam(sys_get_temp_dir(), 'dpt');
        file_put_contents($f, "nim,nama\n2023551005,Nama Baru\n2022511001,Budi Santoso\n260530911001,Mahasiswa Baru\nabc,Salah\n123,Pendek\n");
        (new \Database\Seeders\DptSeeder($f))->run();
        (new \Database\Seeders\DptSeeder($f))->run();
        unlink($f);

        $this->assertSame(3, User::count());
        $this->assertSame('Nama Lama', User::where('nim', '2023551005')->value('name'));
        $this->assertNull(User::where('nim', '2022511001')->value('password'));
        $this->assertSame('Mahasiswa Baru', User::where('nim', '260530911001')->value('name'));
    }

    public function test_semua_prodi_di_dpt_punya_kode_terdaftar(): void
    {
        $f = database_path('seeders/data/dpt.csv');
        if (! is_file($f)) {
            $this->markTestSkipped('dpt.csv tidak ada di lingkungan ini.');
        }
        $kode = \App\Models\Prodi::pluck('kode_prodi')->all();
        $fh = fopen($f, 'r');
        fgetcsv($fh);
        $tak = 0;
        while (($r = fgetcsv($fh)) !== false) {
            $tak += in_array(substr($r[0], 4, -3), $kode, true) ? 0 : 1;
        }
        $this->assertSame(0, $tak, 'NIM DPT dengan kode prodi tak dikenal');
    }

    /** Foto dari kamera HP yang melebihi batas PHP gagal terunggah: tampilkan pesan yang jelas, bukan "validation.uploaded". */
    public function test_foto_gagal_terunggah_karena_terlalu_besar_diberi_pesan_jelas(): void
    {
        $gagal = new UploadedFile(UploadedFile::fake()->image('ktm.jpg')->getRealPath(), 'ktm.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);

        $this->post('/register', ['register_nim' => '2023551005', 'register_password' => 'rahasia1', 'password_confirmation' => 'rahasia1', 'file_url' => $gagal])
            ->assertSessionHasErrors(['file_url' => 'Foto KTM gagal diunggah. Ukurannya maksimal 2 MB: foto ulang KTM, atau kirim tangkapan layarnya.']);
        // Unggahan lain (foto calon, file impor) juga tidak lagi menampilkan kode mentah "validation.uploaded".
        $this->assertSame('Foto gagal diunggah. Pastikan ukurannya tidak melebihi batas, lalu coba lagi.', __('validation.uploaded', ['attribute' => 'Foto']));
    }

    public function test_form_daftar_mengecilkan_foto_otomatis(): void
    {
        $this->get('/register')->assertSee('data-kecilkan', false);
    }
}
