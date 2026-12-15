<?php

namespace Database\Seeders;

use App\Models\Prodi;
use Illuminate\Database\Seeder;

class ProdiSeeder extends Seeder
{
    public function run(): void
    {
        $nama = [
            'Teknik Sipil' => ['511', '514', '30211'],
            'Teknik Arsitektur' => ['521', '524', '30111'],
            'Teknik Mesin' => ['531', '30311'],
            'Teknik Elektro' => ['541', '544', '30411'],
            'Teknologi Informasi' => ['551', '554', '30911'],
            'Teknik Lingkungan' => ['561', '564', '31211'],
            'Teknik Industri' => ['571', '574', '31111'],
        ];
        // Kode = substr(NIM, 4, -3): 3 digit untuk NIM 10 digit (2019-2025), 5 digit untuk NIM 12 digit (angkatan 2026).
        foreach ($nama as $prodi => $daftarKode) {
            foreach ($daftarKode as $kode) {
                Prodi::firstOrCreate(['kode_prodi' => $kode], ['nama_prodi' => $prodi]);
            }
        }
    }
}
