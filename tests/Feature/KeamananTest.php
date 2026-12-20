<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Role;
use App\Models\Suara;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Celah yang bisa dipakai lewat Inspect / DevTools: harus ditolak server. */
class KeamananTest extends TestCase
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

    public function test_daftar_dpt_tidak_bisa_disedot_lewat_calon_fetch(): void
    {
        $this->dpt('2023551005', 'Eka');
        $this->dpt('2023551006', 'Fajar');
        $this->post('/calon/fetch', ['query' => '%'])->assertRedirect('/login');
        $this->actingAs($this->mahasiswa('terdaftar', '2023551077'))->post('/calon/fetch', ['query' => '%'])->assertForbidden();

        $this->actingAs($this->staf());
        $this->post('/calon/fetch', ['query' => '%'])->assertDontSee('Eka')->assertDontSee('Fajar');
        $this->post('/calon/fetch', ['query' => '2023551%'])->assertDontSee('Eka');
        $this->post('/calon/fetch', ['query' => '2023551005'])->assertSee('2023551005 - Eka', false);
    }

    public function test_jumlah_suara_chart_hanya_untuk_panitia(): void
    {
        $this->actingAs($this->mahasiswa())->get('/chart')->assertForbidden();
        $this->actingAs($this->staf())->get('/chart')->assertOk();
    }

    private function bukaVoting(): array
    {
        Carbon::setTestNow(Carbon::parse('2026-01-07 09:00:00', 'Asia/Makassar'));

        return [$this->calon('SMFT', '2021511001', 'A'), $this->calon('SMFT', '2021521002', 'B'), $this->calon('BPMFT', '2024571007', 'G')];
    }

    public function test_vote_dimanipulasi_lewat_inspect_ditolak(): void
    {
        [$s1, $s2, $b1] = $this->bukaVoting();
        $u = $this->mahasiswa();
        foreach ([
            ['smft' => $s1->id, 'bpmft' => $s2->id],   // dua calon SMFT
            ['smft' => $s1->id, 'bpmft' => $s1->id],   // satu calon dapat 2 suara
            ['smft' => $b1->id, 'bpmft' => $s1->id],   // jenis tertukar
            ['smft' => 99999, 'bpmft' => $b1->id],     // calon tidak ada
            ['smft' => [$s1->id, $s2->id], 'bpmft' => $b1->id], // array
        ] as $data) {
            $this->actingAs($u)->post('/vote', $data)->assertSee('Pilihan calon tidak valid');
        }
        $this->assertSame(0, Suara::count());
        $this->assertSame('terverifikasi', Mahasiswa::first()->status);
        $this->post('/vote', ['smft' => $s2->id, 'bpmft' => $b1->id])->assertSee('Vote Disimpan');
    }

    public function test_cek_nama_dpt_dibatasi_agar_tidak_bisa_dienumerasi(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->post('/register/fetch', ['query' => '20235510'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)])->assertOk();
        }
        $this->post('/register/fetch', ['query' => '2023551099'])->assertStatus(429);
    }

    public function test_tebak_sandi_banyak_nim_dari_satu_ip_dikunci(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['nim' => '20235510'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'password' => 'salah'])->assertStatus(302);
        }
        $this->mahasiswa('terverifikasi', '2023551099');
        $this->post('/login', ['nim' => '2023551099', 'password' => 'rahasia1'])->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_ubah_peran_hanya_admin_dan_tervalidasi(): void
    {
        $mhs = $this->mahasiswa();
        $admin = Role::where('name', 'admin')->value('id');
        $sekreUser = $this->staf('sekre', '999999998');

        // sekre tidak bisa menaikkan siapa pun (termasuk dirinya) menjadi admin
        $this->actingAs($sekreUser)->get('/admin')->assertDontSee('admin/role');
        $this->get('/admin/role')->assertForbidden();
        $this->put("/admin/role/update/{$sekreUser->id}", ['role_id' => $admin])->assertForbidden();
        $this->put("/admin/role/update/{$mhs->id}", ['role_id' => $admin])->assertForbidden();
        $this->assertFalse($sekreUser->fresh()->hasRole('admin'));

        $adminUser = $this->staf('admin', '999999999');
        $this->actingAs($adminUser)->putJson("/admin/role/update/{$mhs->id}", ['role_id' => 99999])->assertStatus(422);
        $this->putJson("/admin/role/update/{$adminUser->id}", ['role_id' => Role::where('name', 'mahasiswa')->value('id')])->assertStatus(422);
        $this->assertTrue($adminUser->fresh()->hasRole('admin'));
    }

    public function test_daftar_dibatasi_40_per_menit_per_ip_agar_wifi_kampus_tidak_tertahan(): void
    {
        for ($i = 1; $i <= 40; $i++) {
            $this->post('/register', [])->assertStatus(302);
        }
        $this->post('/register', [])->assertStatus(429);
    }

    public function test_css_dan_js_diberi_penanda_versi_agar_cache_browser_ikut_terbaru(): void
    {
        $v = filemtime(public_path('css/musma.css'));
        $this->get('/')->assertSee('css/musma.css?v='.$v, false)->assertSee('js/ui.js?v=', false)->assertSee('js/hitung.js?v=', false);
        $this->get('/login')->assertSee('css/musma.css?v='.$v, false)->assertSee('js/ui.js?v=', false);
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('css/musma.css?v='.$v, false);
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/')->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin');
    }
}
