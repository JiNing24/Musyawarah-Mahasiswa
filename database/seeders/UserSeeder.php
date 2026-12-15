<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Akun admin awal. HANYA untuk lingkungan lokal (lihat DatabaseSeeder); ganti password sebelum dipakai sungguhan. */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['nim' => '999999999'],
            ['name' => 'Admin Musyawarah Mahasiswa', 'password' => Hash::make('password123'), 'prodi_id' => null]
        );
        $admin->assignRole('admin');
    }
}
