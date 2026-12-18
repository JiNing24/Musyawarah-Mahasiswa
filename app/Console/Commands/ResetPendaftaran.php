<?php

namespace App\Console\Commands;

use App\Models\Mahasiswa;
use App\Models\Role;
use App\Models\Suara;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Mengosongkan semua pendaftaran pemilih (sisa demo/uji coba) agar semua mahasiswa mendaftar dari awal.
 * Yang dihapus: pendaftaran, suara, file KTM, password pemilih, sesi login pemilih.
 * Yang tetap: DPT (nama dan NIM), akun panitia, prodi, peran, dan calon.
 * Contoh: php artisan musma:reset-pendaftaran
 */
class ResetPendaftaran extends Command
{
    protected $signature = 'musma:reset-pendaftaran';

    protected $description = 'Kosongkan semua pendaftaran, suara, dan KTM pemilih (DPT, panitia, dan calon tetap)';

    public function handle(): int
    {
        $mulai = CarbonImmutable::parse(config('musma.voting_mulai'), config('app.timezone'));
        $tutup = CarbonImmutable::parse(config('musma.voting_tutup'), config('app.timezone'));
        if (now()->between($mulai, $tutup)) {
            $this->error('Ditolak: sekarang masih masa voting ('.config('musma.voting_mulai').' s.d. '.config('musma.voting_tutup').'). Ubah jadwal di .env dulu bila ini memang uji coba.');

            return self::FAILURE;
        }

        // Pemilih yang dijadikan panitia lewat menu Role tidak ikut dikosongkan.
        $idStaf = DB::table('model_has_roles')
            ->whereIn('role_id', Role::whereIn('name', ['superadmin', 'admin', 'sekre'])->pluck('id'))
            ->pluck('model_id');
        $pendaftar = Mahasiswa::whereNotIn('user_id', $idStaf)->get();

        if ($pendaftar->isEmpty()) {
            $this->info('Tidak ada pendaftaran pemilih. Tidak ada yang perlu dikosongkan.');

            return self::SUCCESS;
        }

        $perStatus = $pendaftar->countBy('status');
        $suara = Suara::whereIn('mahasiswa_id', $pendaftar->pluck('id'))->count();
        $this->warn("Akan dihapus: {$pendaftar->count()} pendaftar (terdaftar: ".($perStatus['terdaftar'] ?? 0)
            .', terverifikasi: '.($perStatus['terverifikasi'] ?? 0).', sudah memilih: '.($perStatus['voted'] ?? 0)."), {$suara} suara, dan file KTM-nya.");
        $this->line('DPT, akun panitia, dan calon tidak diubah. Tindakan ini tidak bisa dibatalkan.');

        if ($this->ask('Ketik HAPUS untuk mengosongkan semua pendaftaran') !== 'HAPUS') {
            $this->warn('Dibatalkan. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        $idMahasiswa = $pendaftar->pluck('id');
        $idUser = $pendaftar->pluck('user_id');
        $roleMahasiswa = Role::where('name', 'mahasiswa')->value('id');

        DB::transaction(function () use ($idMahasiswa, $idUser, $roleMahasiswa) {
            Suara::whereIn('mahasiswa_id', $idMahasiswa)->delete();
            Mahasiswa::whereIn('id', $idMahasiswa)->delete();
            User::whereIn('id', $idUser)->update(['password' => null, 'remember_token' => null]);
            DB::table('model_has_roles')->whereIn('model_id', $idUser)->where('role_id', $roleMahasiswa)->delete();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->whereIn('user_id', $idUser)->delete();
            }
        });

        // File dihapus setelah data berhasil, agar KTM tidak hilang bila transaksi gagal.
        Storage::delete($pendaftar->pluck('file_url')->filter()->all());

        $this->info("Selesai: {$pendaftar->count()} pendaftaran dan {$suara} suara dikosongkan. Semua mahasiswa di DPT bisa mendaftar dari awal.");

        return self::SUCCESS;
    }
}
