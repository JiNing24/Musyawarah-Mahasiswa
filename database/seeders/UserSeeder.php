<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Akun admin DEMO (sandi lemah, tertulis di kode). Hanya untuk latihan lokal; menolak berjalan di production. */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('UserSeeder (akun demo) tidak boleh dijalankan di production. Buat akun staf dengan StafSeeder atau php artisan musma:admin.');
        }

        $admin = User::firstOrCreate(
            ['nim' => '999999999'],
            ['name' => 'Admin Musyawarah Mahasiswa', 'password' => Hash::make('password123'), 'prodi_id' => null]
        );
        $admin->assignRole('admin');
    }
}
