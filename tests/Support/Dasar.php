<?php

namespace Tests\Support;

use App\Models\Calon;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/** Bahan bersama: peran dan prodi ter-seed, penyimpanan palsu, dan pembuat data. */
trait Dasar
{
    protected function siapkanDasar(): void
    {
        $this->seed([RoleSeeder::class, ProdiSeeder::class]);
        Storage::fake('local');
        Storage::fake('public');
    }

    /** Pengguna DPT yang belum mendaftar (password kosong). */
    protected function dpt(string $nim = '2023551005', string $nama = 'Eka Wulandari'): User
    {
        return User::create(['nim' => $nim, 'name' => $nama]);
    }

    protected function mahasiswa(string $status = 'terverifikasi', string $nim = '2023551005'): User
    {
        $u = $this->dpt($nim, 'Mhs '.$nim);
        $u->update(['password' => Hash::make('rahasia1'), 'prodi_id' => Prodi::where('kode_prodi', substr($nim, 4, -3))->value('id')]);
        $u->assignRole('mahasiswa');
        Storage::put("img/mahasiswa/$nim.png", 'x');
        (new Mahasiswa())->forceFill(['user_id' => $u->id, 'status' => $status, 'file_url' => "img/mahasiswa/$nim.png"])->save();

        return $u->fresh();
    }

    protected function staf(string $role = 'admin', string $nim = '999999999'): User
    {
        $u = User::create(['nim' => $nim, 'name' => 'Staf '.$role, 'password' => Hash::make('rahasia1')]);
        $u->assignRole($role);

        return $u;
    }

    protected function calon(string $jenis = 'SMFT', string $nim = '2021511001', string $panggilan = 'Andi'): Calon
    {
        $u = User::firstOrCreate(['nim' => $nim], ['name' => "Calon $nim"]);

        return Calon::create(['user_id' => $u->id, 'nama_panggilan' => $panggilan, 'visi' => 'Visi', 'misi' => 'Misi', 'jenis_calon' => $jenis, 'photo_url' => 'img/calon/x.png']);
    }
}
