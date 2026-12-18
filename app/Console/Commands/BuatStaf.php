<?php

namespace App\Console\Commands;

use App\Models\Mahasiswa;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat akun admin/sekre di server, atau mengganti sandinya.
 * Contoh: php artisan musma:admin 999999999 --nama="Panitia Utama"
 *         php artisan musma:admin 999999998 --nama="Sekretaris" --role=sekre
 */
class BuatStaf extends Command
{
    protected $signature = 'musma:admin {nim : NIM/ID akun staf (disarankan bukan NIM di DPT)}
                            {--nama= : Nama yang tampil di navbar}
                            {--role=admin : superadmin, admin, atau sekre}';

    protected $description = 'Buat akun admin/sekre atau ganti sandinya (sandi diketik tersembunyi)';

    public function handle(): int
    {
        $nim = trim($this->argument('nim'));
        $role = $this->option('role');

        if (! preg_match('/^\d{5,12}$/', $nim)) {
            $this->error('NIM harus 5 sampai 12 angka.');

            return self::FAILURE;
        }
        if (! in_array($role, ['superadmin', 'admin', 'sekre'], true)) {
            $this->error('Role harus superadmin, admin, atau sekre.');

            return self::FAILURE;
        }

        $user = User::where('nim', $nim)->first();

        if ($user && Mahasiswa::where('user_id', $user->id)->exists()) {
            $this->error("NIM {$nim} sudah terdaftar sebagai pemilih. Pakai NIM/ID lain untuk akun staf.");

            return self::FAILURE;
        }
        if ($user && $user->password === null
            && ! $this->confirm("NIM {$nim} ({$user->name}) ada di DPT. Jika dijadikan staf, ia tidak bisa mendaftar sebagai pemilih. Lanjutkan?")) {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        $sandi = (string) $this->secret('Sandi baru (minimal 8 karakter)');
        if (mb_strlen($sandi) < 8) {
            $this->error('Sandi minimal 8 karakter.');

            return self::FAILURE;
        }
        if ($sandi !== (string) $this->secret('Ulangi sandi')) {
            $this->error('Sandi tidak sama.');

            return self::FAILURE;
        }

        $nama = $this->option('nama') ?: ($user->name ?? ucfirst($role).' Musyawarah Mahasiswa');
        $baru = ! $user;
        $user ??= new User(['nim' => $nim]);
        $user->name = $nama;
        $user->password = Hash::make($sandi);
        $user->save();

        $idRole = Role::firstOrCreate(['name' => $role, 'guard_name' => 'web'])->id;
        $user->roles()->sync([$idRole]); // satu peran per akun

        $this->info(($baru ? 'Akun dibuat' : 'Akun diperbarui').": {$nim} ({$nama}) sebagai {$role}.");

        return self::SUCCESS;
    }
}
