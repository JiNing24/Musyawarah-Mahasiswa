<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Dasar;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tamu_melihat_landing_alur_dan_calon(): void
    {
        $this->calon('SMFT', '2021511001', 'Andi');
        $this->get('/')->assertOk()->assertSee('Musyawarah')->assertSee('Alur Pemilihan Musyawarah Mahasiswa Fakultas Teknik')->assertSee('Andi')
            ->assertSee('Silakan login dengan akun terverifikasi untuk memilih.');
    }

    public function test_pesan_status_sesuai_keadaan_akun(): void
    {
        $this->actingAs($this->mahasiswa('terdaftar'))->get('/')->assertSee('Akun Anda sedang dalam proses verifikasi oleh panitia.');
        $this->actingAs($this->mahasiswa('terverifikasi', '2023551006'))->get('/')->assertSee('Akun Anda sudah terverifikasi.');
        $this->actingAs($this->mahasiswa('voted', '2023551007'))->get('/')->assertSee('Anda sudah memilih. Terima kasih.');
        $this->actingAs($this->staf())->get('/')->assertSee('Akun ini bukan akun pemilih.');
    }

    public function test_countdown_mengikuti_empat_fase_jadwal(): void
    {
        $fase = [
            ['2025-12-20 10:00:00', 'Registrasi dibuka dalam', '2025-12-31T16:00:00Z'],
            ['2026-01-03 10:00:00', 'Registrasi ditutup dalam', '2026-01-06T15:59:59Z'],
            ['2026-01-07 05:00:00', 'Voting dimulai dalam', '2026-01-06T22:00:00Z'],
            ['2026-01-07 10:00:00', 'Voting ditutup dalam', '2026-01-07T10:00:00Z'],
        ];
        foreach ($fase as [$waktu, $label, $target]) {
            Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Makassar'));
            $this->get('/')->assertSee($label)->assertSee('data-target="'.$target.'"', false);
        }

        Carbon::setTestNow(Carbon::parse('2026-01-08 00:00:00', 'Asia/Makassar'));
        $this->get('/')->assertSee('Voting telah ditutup.')->assertDontSee('data-target', false);
    }

    public function test_jadwal_bisa_diubah_lewat_config_untuk_countdown_popup_dan_vote(): void
    {
        config([
            'musma.registrasi_mulai' => '2027-03-01 08:00:00', 'musma.registrasi_tutup' => '2027-03-05 20:00:00',
            'musma.voting_mulai' => '2027-03-10 07:30:00', 'musma.voting_tutup' => '2027-03-10 15:00:00',
        ]);
        $this->calon('SMFT', '2021511001', 'Andi');
        Carbon::setTestNow(Carbon::parse('2027-03-02 09:00:00', 'Asia/Makassar'));
        $this->get('/')->assertSee('Registrasi ditutup dalam')->assertSee('1 Maret 2027 – 5 Maret 2027')
            ->assertSee('10 Maret 2027 pukul 07.30 - 15.00');

        $u = $this->mahasiswa();
        $this->actingAs($u)->post('/vote', ['smft' => 1, 'bpmft' => 1])
            ->assertSee('Vote hanya dapat dilakukan pada tanggal 10 Maret 2027 pukul 07.30 - 15.00');

        Carbon::setTestNow(Carbon::parse('2027-03-10 08:00:00', 'Asia/Makassar'));
        $this->post('/vote', ['smft' => 1, 'bpmft' => 999])->assertSee('Pilihan calon tidak valid'); // jendela terbuka, lolos ke cek calon
    }

    public function test_seeder_demo_menolak_production_dan_akun_admin_hanya_di_lokal(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new \Database\Seeders\DemoSeeder())->run();
    }

    public function test_database_seeder_bersih_tanpa_akun_dummy(): void
    {
        $this->app['env'] = 'local';
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->assertSame(20, \App\Models\Prodi::count());
        $this->assertSame(0, \App\Models\Calon::count());
        $this->assertSame(0, \App\Models\Mahasiswa::count());
        foreach (['999999999', '999999998', '2022531003', '2023551005', '2025551999'] as $nim) {
            $this->assertNull(\App\Models\User::where('nim', $nim)->whereNotNull('password')->first(), "akun dummy $nim");
        }
    }

    public function test_data_demo_hanya_bila_diminta(): void
    {
        $this->seed([\Database\Seeders\UserSeeder::class, \Database\Seeders\DemoSeeder::class]);
        $this->assertSame(4, \App\Models\Calon::count());
        $this->assertTrue(\App\Models\User::where('nim', '999999999')->first()->hasRole('admin'));
    }

    public function test_seeder_staf_dari_csv(): void
    {
        $f = tempnam(sys_get_temp_dir(), 'staf');
        file_put_contents($f, "nim,nama,peran,sandi\n900000001,Super Admin Musyawarah Mahasiswa,admin,Rahasia#2026a\n900000004,Sekretaris 1,sekre,Rahasia#2026b\n900000009,Salah,superuser,Rahasia#2026c\n900000010,Pendek,sekre,abc\n");
        (new \Database\Seeders\StafSeeder($f))->run();
        (new \Database\Seeders\StafSeeder($f))->run(); // aman diulang
        unlink($f);

        $a = \App\Models\User::where('nim', '900000001')->first();
        $this->assertTrue($a->hasRole('admin'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Rahasia#2026a', $a->password));
        $this->assertTrue(\App\Models\User::where('nim', '900000004')->first()->hasRole('sekre'));
        $this->assertNull(\App\Models\User::where('nim', '900000009')->first(), 'peran tidak dikenal dilewati');
        $this->assertNull(\App\Models\User::where('nim', '900000010')->first(), 'sandi < 8 dilewati');
        $this->assertSame(1, \App\Models\Role_model::where('model_id', $a->id)->count());
    }

    public function test_hitung_mundur_tampil_di_hero_dan_navbar_menampilkan_nama(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-06 06:00:00', 'Asia/Makassar'));
        $u = $this->mahasiswa('terverifikasi', '2023551005');
        $html = $this->actingAs($u)->get('/')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-hitung'), 'hero + E-Voting Center');
        $this->assertLessThan(strpos($html, 'id="tentang"'), strpos($html, 'hitung-gelap'), 'countdown ada di hero');
        $this->assertMatchesRegularExpression('/class="nama"[^>]*>&#9679; Mhs 2023551005/', $html);
    }

    public function test_tombol_kirim_dan_pilihan_hanya_untuk_yang_bisa_memilih(): void
    {
        $this->calon('SMFT', '2021511001', 'Andi');
        $this->calon('BPMFT', '2024571007', 'Gita');
        Carbon::setTestNow(Carbon::parse('2026-01-07 09:00:00', 'Asia/Makassar')); // voting dibuka

        $this->get('/')->assertDontSee('id="kirim-suara"', false)->assertDontSee('data-pilih=', false)->assertSee('Visi dan misi');
        $this->actingAs($this->mahasiswa('terdaftar', '2023551001'))->get('/')->assertDontSee('id="kirim-suara"', false);
        $this->actingAs($this->mahasiswa('voted', '2023551002'))->get('/')->assertDontSee('id="kirim-suara"', false);
        $this->actingAs($this->staf())->get('/')->assertDontSee('id="kirim-suara"', false);

        $siap = $this->mahasiswa('terverifikasi', '2023551003');
        $this->actingAs($siap)->get('/')->assertSee('id="kirim-suara"', false)->assertSee('data-pilih="smft"', false);

        Carbon::setTestNow(Carbon::parse('2026-01-08 09:00:00', 'Asia/Makassar')); // voting ditutup
        $this->actingAs($siap)->get('/')->assertDontSee('id="kirim-suara"', false);
    }

    public function test_seeder_akun_demo_menolak_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new \Database\Seeders\UserSeeder())->run();
    }

    public function test_foto_calon_jadi_poster_utuh_tanpa_hiasan_tambahan(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $ada = $this->calon('SMFT', '2021511001', 'Andi');
        \Illuminate\Support\Facades\Storage::disk('public')->put($ada->photo_url, 'x');
        $this->calon('BPMFT', '2024571007', 'Gita')->update(['photo_url' => 'img/calon/belum-ada.png']);   // file fotonya belum ada

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'class="bingkai poster"'), 'Calon dengan foto tampil sebagai poster.');
        $this->assertSame(1, substr_count($html, 'class="bingkai"'), 'Calon tanpa foto tetap memakai bingkai bawaan.');
    }
}
