<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function index()
    {
        return view('auth.register');
    }

    /** Mengisi kolom Nama: teks biasa, sama seperti repo. */
    public function fetchByNIM(Request $request)
    {
        $query = $request->get('query');
        if ($query) {
            $user = User::where('nim', $query)->select('nim', 'name')->first();

            return $user ? $user->name : 'Mahasiswa tidak ditemukan';
        }

        return '';
    }

    public function create(Request $request)
    {
        $request->validate(
            [
                'register_nim' => 'required|digits_between:10,12',
                'register_password' => 'required|min:4|max:30',
                'password_confirmation' => 'required|min:4|max:30|same:register_password',
                'file_url' => 'mimes:jpeg,jpg,png,gif|required|max:2000',
            ],
            [
                'file_url.mimes' => 'Format file tidak didukung, silahkan masukan format gambar: jpeg, jpg, atau png',
                'file_url.max' => 'Ukuran file tidak boleh lebih dari 2Mb',
                'file_url.required' => 'Foto tidak boleh kosong',
                'register_nim.required' => 'NIM tidak boleh kosong',
                'register_nim.digits_between' => 'NIM harus 10 sampai 12 angka',
                'register_password.required' => 'Password tidak boleh kosong',
                'register_password.min' => 'Password minimal 4 karakter',
                'register_password.max' => 'Password maksimal 30 karakter',
                'password_confirmation.required' => 'Ketik ulang password tidak boleh kosong',
                'password_confirmation.same' => 'Ketik ulang password tidak cocok',
            ]
        );

        // NIM dan nama sudah ada di tabel users (DPT); pendaftaran hanya mengisi password dan dokumen.
        $user = User::where('nim', $request->register_nim)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'register_nim' => ['NIM tidak di temukan'],
                'nama_hidden' => ['Mahasiswa tidak di temukan'],
            ]);
        }

        if (Mahasiswa::where('user_id', $user->id)->first()) {
            throw ValidationException::withMessages(['register_nim' => ['NIM telah terdaftar. Lupa password? Buka halaman Bantuan di bawah formulir.']]);
        }

        // Kode prodi = digit ke-5 sampai ke-7 NIM.
        $kode_prodi = substr($request->register_nim, 4, -3);
        $prodi = Prodi::where('kode_prodi', $kode_prodi)->first();
        if (! $prodi) {
            throw ValidationException::withMessages(['register_nim' => ['Program studi pada NIM tidak dikenali']]);
        }

        $user->prodi_id = $prodi->id;
        $user->password = Hash::make($request->register_password);

        $mahasiswa = new Mahasiswa();
        $mahasiswa->user_id = $user->id;

        $slug = Str::slug($request->register_nim);
        if ($request->file('file_url')) {
            $gambar = $request->file('file_url');
            $mahasiswa->file_url = $gambar->storeAs('img/mahasiswa', "{$slug}.{$gambar->extension()}");
        }

        if ($user->save() && $mahasiswa->save()) {
            $user->assignRole('mahasiswa');
            if (Auth::attempt(['nim' => $request->register_nim, 'password' => $request->register_password])) {
                $request->session()->regenerate();

                return redirect()->route('home');
            }
        }
    }
}
