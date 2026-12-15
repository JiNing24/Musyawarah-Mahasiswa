<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->command->info('Role are seeded!');
        $this->call(ProdiSeeder::class);
        $this->command->info('Program Studi are seeded!');

        $this->call(DptSeeder::class);  // DPT asli dari data/dpt.csv (dilewati bila berkas tidak ada)
        $this->call(StafSeeder::class); // akun admin/sekre dari data/staf.csv (dilewati bila tidak ada)

        // Data dummy (akun 999999999, Citra, Eka, calon contoh) tidak lagi dibuat otomatis.
        // Untuk latihan atau video saja: php artisan db:seed --class=UserSeeder lalu --class=DemoSeeder
    }
}
