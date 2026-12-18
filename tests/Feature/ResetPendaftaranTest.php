<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Mahasiswa;
use App\Models\Role;
use App\Models\Suara;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Mengosongkan pendaftaran demo/uji coba agar semua mahasiswa mendaftar dari awal. */
class ResetPendaftaranTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    private const TANYA = 'Ketik HAPUS untuk mengosongkan semua pendaftaran';

    public function test_semua_pendaftaran_suara_dan_ktm_dikosongkan_dpt_staf_dan_calon_tetap(): void
    {
        $a = $this->mahasiswa('terdaftar', '2023551005');
        $b = $this->mahasiswa('terverifikasi', '2023551006');
        $c = $this->mahasiswa('voted', '2023551007');
        $calon = $this->calon();
        Suara::create(['mahasiswa_id' => Mahasiswa::where('user_id', $c->id)->value('id'), 'calon_id' => $calon->id]);
        $staf = $this->staf('superadmin', '900000001');
        DB::table('sessions')->insert([
            ['id' => 'sesi-mhs', 'user_id' => $c->id, 'payload' => 'x', 'last_activity' => time()],
            ['id' => 'sesi-staf', 'user_id' => $staf->id, 'payload' => 'x', 'last_activity' => time()],
        ]);

        $this->artisan('musma:reset-pendaftaran')
            ->expectsOutputToContain('3 pendaftar')
            ->expectsQuestion(self::TANYA, 'HAPUS')
            ->assertSuccessful();

        $this->assertSame([0, 0], [Mahasiswa::count(), Suara::count()]);
        foreach ([$a, $b, $c] as $u) {
            $u = $u->fresh();
            $this->assertNotNull($u, 'baris DPT tetap ada');
            $this->assertNull($u->password);
            $this->assertFalse($u->hasRole('mahasiswa'));
            Storage::disk('local')->assertMissing("img/mahasiswa/{$u->nim}.png");
        }
        $this->assertTrue(Auth::validate(['nim' => '900000001', 'password' => 'rahasia1']), 'akun staf tidak tersentuh');
        $this->assertTrue($staf->fresh()->hasRole('superadmin'));
        $this->assertSame(1, Calon::count(), 'calon diurus terpisah');
        $this->assertSame(['sesi-staf'], DB::table('sessions')->pluck('id')->all(), 'sesi pemilih lama dikeluarkan');
    }

    public function test_setelah_dikosongkan_nim_bisa_mendaftar_lagi(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $this->artisan('musma:reset-pendaftaran')->expectsQuestion(self::TANYA, 'HAPUS')->assertSuccessful();

        $this->post('/register', [
            'register_nim' => '2023551005', 'register_password' => 'sandiBaru1', 'password_confirmation' => 'sandiBaru1',
            'file_url' => UploadedFile::fake()->image('ktm.png'),
        ])->assertRedirect('/');
        $this->assertSame('terdaftar', Mahasiswa::first()->status);
    }

    public function test_jawaban_selain_hapus_membatalkan(): void
    {
        $this->mahasiswa('terverifikasi', '2023551005');
        $this->artisan('musma:reset-pendaftaran')->expectsQuestion(self::TANYA, 'hapus aja')->assertFailed();

        $this->assertSame(1, Mahasiswa::count());
        $this->assertTrue(Auth::validate(['nim' => '2023551005', 'password' => 'rahasia1']));
    }

    public function test_ditolak_saat_masa_voting_berlangsung(): void
    {
        config(['musma.voting_mulai' => now()->subHour()->format('Y-m-d H:i:s'), 'musma.voting_tutup' => now()->addHour()->format('Y-m-d H:i:s')]);
        $this->mahasiswa('voted', '2023551005');

        $this->artisan('musma:reset-pendaftaran')->expectsOutputToContain('masa voting')->assertFailed();
        $this->assertSame(1, Mahasiswa::count());
    }

    public function test_pemilih_yang_dijadikan_panitia_tidak_ikut_dikosongkan(): void
    {
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $u->roles()->sync([Role::where('name', 'admin')->value('id')]);
        $this->mahasiswa('terdaftar', '2023551006');

        $this->artisan('musma:reset-pendaftaran')->expectsQuestion(self::TANYA, 'HAPUS')->assertSuccessful();

        $this->assertSame([$u->id], Mahasiswa::pluck('user_id')->all());
        $this->assertNotNull($u->fresh()->password);
    }

    public function test_tidak_ada_pendaftar_tidak_bertanya(): void
    {
        $this->dpt('2023551005');
        $this->artisan('musma:reset-pendaftaran')->expectsOutputToContain('Tidak ada pendaftaran')->assertSuccessful();
        $this->assertNotNull(User::where('nim', '2023551005')->first());
    }
}
