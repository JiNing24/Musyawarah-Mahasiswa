<?php

namespace Database\Seeders;

use App\Models\Calon;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/** Data contoh untuk mencoba alur. Menolak berjalan di production. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DemoSeeder tidak boleh dijalankan di production.');
        }

        $sekre = User::firstOrCreate(['nim' => '999999998'], ['name' => 'Sekretaris', 'password' => Hash::make('password123')]);
        $sekre->assignRole('sekre');

        // DPT: nim + nama, password kosong sampai mendaftar. Digit ke-5..7 NIM = kode prodi.
        $dpt = [
            ['2021511001', 'Andi Pratama'], ['2021521002', 'Budi Santoso'], ['2022531003', 'Citra Dewi'],
            ['2022541004', 'Dimas Saputra'], ['2023551005', 'Eka Wulandari'], ['2023561006', 'Fajar Nugraha'],
            ['2024571007', 'Gita Lestari'], ['2024551008', 'Hadi Wijaya'],
            ['2025551999', 'Raka Aditya'], // akun fiktif untuk demo/video registrasi
        ];
        foreach ($dpt as [$nim, $nama]) {
            User::firstOrCreate(['nim' => $nim], ['name' => $nama]);
        }

        // Gambar dokumen contoh untuk akun demo (disk privat, sama seperti KTM asli).
        $contoh = database_path('seeders/data/contoh-dokumen.png');
        if (is_file($contoh)) {
            Storage::put('img/mahasiswa/demo.png', file_get_contents($contoh));
        }

        // Dua orang mendaftar dan menunggu verifikasi, dua sudah terverifikasi.
        foreach ([['2022531003', 'terdaftar'], ['2022541004', 'terdaftar'], ['2023551005', 'terverifikasi'], ['2023561006', 'terverifikasi']] as [$nim, $status]) {
            $u = User::where('nim', $nim)->first();
            $u->update([
                'password' => Hash::make('Mahasiswa123'),
                'prodi_id' => Prodi::where('kode_prodi', substr($nim, 4, -3))->value('id'),
            ]);
            $u->assignRole('mahasiswa');
            Mahasiswa::firstOrCreate(['user_id' => $u->id], [
                'status' => $status, 'file_url' => 'img/mahasiswa/demo.png',
                'verified_at' => $status === 'terverifikasi' ? now()->toDateString() : null,
            ]);
        }

        // Calon dengan foto contoh dari database/seeders/data/calon (disalin ke disk public).
        foreach ([
            ['2021511001', 'Andi', 'SMFT'], ['2021521002', 'Budi', 'SMFT'],
            ['2024571007', 'Gita', 'BPMFT'], ['2024551008', 'Hadi', 'BPMFT'],
        ] as [$nim, $panggilan, $jenis]) {
            $foto = 'img/calon/'.strtolower($panggilan).'.png';
            $sumber = database_path('seeders/data/calon/'.strtolower($panggilan).'.png');
            if (is_file($sumber)) {
                Storage::disk('public')->put($foto, file_get_contents($sumber));
            }
            Calon::firstOrCreate(['user_id' => User::where('nim', $nim)->value('id'), 'jenis_calon' => $jenis], [
                'nama_panggilan' => $panggilan,
                'visi' => 'Kampus Teknik yang terbuka dan saling menguatkan.',
                'misi' => "Layanan mahasiswa yang cepat.\nTransparansi kegiatan.",
                'photo_url' => $foto,
            ]);
        }
    }
}
