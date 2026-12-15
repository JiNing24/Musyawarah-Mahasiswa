<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Dasar;
use Tests\TestCase;

/** Ganti sandi mandiri: hanya akun staf (superadmin/admin dan sekre). */
class GantiSandiTest extends TestCase
{
    use RefreshDatabase, Dasar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDasar();
    }

    private function ganti(array $lebih = [])
    {
        return $this->from('/admin/sandi')->put('/admin/sandi', $lebih + [
            'sandi_lama' => 'rahasia1', 'sandi_baru' => 'SandiBaru#2026', 'sandi_baru_confirmation' => 'SandiBaru#2026',
        ]);
    }

    public function test_hanya_staf_yang_bisa_membuka(): void
    {
        $this->get('/admin/sandi')->assertRedirect('/login');
        $mhs = $this->mahasiswa();
        $this->actingAs($mhs)->get('/admin/sandi')->assertForbidden();
        $this->actingAs($mhs)->put('/admin/sandi', [])->assertForbidden();
        $this->actingAs($this->staf('admin'))->get('/admin/sandi')->assertOk()->assertSee('Ganti sandi');
        $this->actingAs($this->staf('sekre', '999999998'))->get('/admin/sandi')->assertOk();
    }

    public function test_menu_ganti_sandi_tampil_untuk_staf_saja(): void
    {
        $this->actingAs($this->staf('sekre', '999999998'))->get('/admin')->assertSee('admin/sandi');
        $this->actingAs($this->mahasiswa())->get('/')->assertDontSee('admin/sandi');
    }

    public function test_berhasil_ganti_lalu_login_dengan_sandi_baru(): void
    {
        $u = $this->staf('sekre', '999999998');
        $this->actingAs($u);
        $this->ganti()->assertRedirect('/admin/sandi')->assertSessionHas('status');
        $this->assertTrue(Hash::check('SandiBaru#2026', $u->fresh()->password));

        auth()->logout();
        $this->post('/login', ['nim' => '999999998', 'password' => 'rahasia1'])->assertSessionHasErrors('nim');
        $this->post('/login', ['nim' => '999999998', 'password' => 'SandiBaru#2026'])->assertRedirect('/');
    }

    public function test_sesi_di_perangkat_lain_dikeluarkan(): void
    {
        $u = $this->staf();
        DB::table('sessions')->insert(['id' => 'perangkat-lain', 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($u);
        $this->ganti()->assertSessionHas('status');
        $this->assertSame(0, DB::table('sessions')->where('id', 'perangkat-lain')->count());
    }

    public function test_sandi_lama_salah_ditolak(): void
    {
        $u = $this->staf();
        $this->actingAs($u);
        $this->ganti(['sandi_lama' => 'salah123'])->assertSessionHasErrors(['sandi_lama' => 'Sandi lama salah.']);
        $this->assertTrue(Hash::check('rahasia1', $u->fresh()->password));
    }

    public function test_validasi_sandi_baru(): void
    {
        $u = $this->staf();
        $this->actingAs($u);
        $this->ganti(['sandi_baru' => 'pendek', 'sandi_baru_confirmation' => 'pendek'])->assertSessionHasErrors('sandi_baru');
        $this->ganti(['sandi_baru_confirmation' => 'BedaSandi#1'])->assertSessionHasErrors('sandi_baru');
        $this->ganti(['sandi_baru' => 'rahasia1', 'sandi_baru_confirmation' => 'rahasia1'])->assertSessionHasErrors('sandi_baru');
        $this->assertTrue(Hash::check('rahasia1', $u->fresh()->password));
    }

    public function test_percobaan_dibatasi(): void
    {
        $this->actingAs($this->staf());
        for ($i = 0; $i < 5; $i++) {
            $this->ganti(['sandi_lama' => 'salah'.$i]);
        }
        $this->ganti(['sandi_lama' => 'salah9'])->assertStatus(429);
    }
}
