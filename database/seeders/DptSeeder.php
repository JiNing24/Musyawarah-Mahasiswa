<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Mengisi DPT (users: nim + nama, password kosong) dari database/seeders/data/dpt.csv. Aman dijalankan ulang. */
class DptSeeder extends Seeder
{
    public function __construct(private ?string $berkas = null)
    {
    }

    public function run(): void
    {
        $berkas = $this->berkas ?? database_path('seeders/data/dpt.csv');
        if (! is_file($berkas)) {
            $this->command?->warn("DPT dilewati: {$berkas} tidak ditemukan.");

            return;
        }

        $fh = fopen($berkas, 'r');
        fgetcsv($fh); // header: nim,nama
        $now = now();
        $batch = [];
        $jumlah = 0;
        $simpan = function () use (&$batch, &$jumlah) {
            $jumlah += DB::table('users')->insertOrIgnore($batch);
            $batch = [];
        };

        while (($r = fgetcsv($fh)) !== false) {
            if (count($r) < 2 || ! preg_match('/^\d{10,12}$/', trim($r[0]))) {
                continue;
            }
            $batch[] = ['nim' => trim($r[0]), 'name' => trim($r[1]), 'created_at' => $now, 'updated_at' => $now];
            if (count($batch) >= 500) {
                $simpan();
            }
        }
        fclose($fh);
        if ($batch) {
            $simpan();
        }

        $this->command?->info("DPT: {$jumlah} mahasiswa baru ditambahkan.");
    }
}
