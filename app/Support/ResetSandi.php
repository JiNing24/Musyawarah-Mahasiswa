<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/** Reset password pemilih menjadi NIM-nya. Dipakai menu Mahasiswa dan bot Telegram. */
class ResetSandi
{
    /** false bila akun milik panitia (sandi panitia hanya diganti lewat php artisan musma:admin). */
    public static function keNim(User $user): bool
    {
        if ($user->hasRole('superadmin|admin|sekre')) {
            return false;
        }
        $user->password = Hash::make($user->nim);
        $user->save();

        return true;
    }
}
