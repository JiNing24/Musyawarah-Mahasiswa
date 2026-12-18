<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat akun staf dari database/seeders/data/staf.csv (kolom: nim,nama,peran,sandi; peran superadmin|admin|sekre).
 * Berkas berisi sandi asli: tidak ikut git. Akun yang sudah ada tidak diubah sandinya
 * (ganti sandi pakai: php artisan musma:admin <nim>).
 */
class StafSeeder extends Seeder
{
    public function __construct(private ?string $berkas = null)
    {
    }

    public function run(): void
    {
        $berkas = $this->berkas ?? database_path('seeders/data/staf.csv');
        if (! is_file($berkas)) {
            $this->command?->warn("Akun staf dilewati: {$berkas} tidak ditemukan. Buat dengan: php artisan musma:admin");

            return;
        }

        $fh = fopen($berkas, 'r');
        fgetcsv($fh);
        $dibuat = 0;
        while (($r = fgetcsv($fh)) !== false) {
            [$nim, $nama, $peran, $sandi] = array_map('trim', array_pad($r, 4, ''));
            if (! preg_match('/^\d{5,12}$/', $nim) || ! in_array($peran, ['superadmin', 'admin', 'sekre'], true) || mb_strlen($sandi) < 8) {
                $this->command?->warn("Baris dilewati: {$nim}");
                continue;
            }
            if (User::where('nim', $nim)->exists()) {
                continue;
            }
            $u = User::create(['nim' => $nim, 'name' => $nama ?: ucfirst($peran), 'password' => Hash::make($sandi)]);
            $u->roles()->sync([Role::firstOrCreate(['name' => $peran, 'guard_name' => 'web'])->id]);
            $dibuat++;
        }
        fclose($fh);

        $this->command?->info("Akun staf: {$dibuat} dibuat.");
    }
}
