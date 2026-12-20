<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Ganti sandi mandiri: staf di /admin/sandi, pemilih di /ganti-sandi. */
class SandiController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.sandi', $this->halaman($request));
    }

    /** Alamat form dan tombol batal mengikuti peran: staf di area admin, pemilih di beranda. */
    private function halaman(Request $request): array
    {
        return $request->user()->hasRole('superadmin|admin|sekre')
            ? ['aksi' => url('admin/sandi'), 'kembali' => url('admin'), 'nav' => 'admin']
            : ['aksi' => url('ganti-sandi'), 'kembali' => route('home'), 'nav' => 'pemilih'];
    }

    public function update(Request $request)
    {
        $request->validate([
            'sandi_lama' => ['required', 'current_password'],
            'sandi_baru' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:sandi_lama', Rule::notIn([$request->user()->nim, '0000'])],
        ], [
            'sandi_lama.required' => 'Sandi lama wajib diisi.',
            'sandi_lama.current_password' => 'Sandi lama salah.',
            'sandi_baru.required' => 'Sandi baru wajib diisi.',
            'sandi_baru.min' => 'Sandi baru minimal 8 karakter.',
            'sandi_baru.max' => 'Sandi baru maksimal 72 karakter.',
            'sandi_baru.confirmed' => 'Ulangi sandi baru tidak sama.',
            'sandi_baru.different' => 'Sandi baru harus berbeda dari sandi lama.',
            'sandi_baru.not_in' => 'Sandi baru tidak boleh NIM atau 0000 karena mudah ditebak.',
        ]);

        $user = $request->user();
        $user->password = Hash::make($request->sandi_baru);
        $user->save();

        // Keluarkan sesi di perangkat lain; sesi sekarang diperbarui agar tetap masuk.
        $request->session()->regenerate();
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();

        return redirect($this->halaman($request)['aksi'])->with('status', 'Sandi berhasil diganti. Gunakan sandi baru saat login berikutnya.');
    }
}
