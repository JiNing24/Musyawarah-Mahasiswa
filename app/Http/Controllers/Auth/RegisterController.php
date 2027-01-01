<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
        // Spasi/tanda yang ikut tertempel (mis. "2605 3121 1006") dibuang; yang dicari hanya angkanya.
        $query = preg_replace('/\D/', '', (string) $request->get('query'));
        if ($query) {
            $user = User::where('nim', $query)->select('nim', 'name')->first();

            return $user ? $user->name : 'Mahasiswa tidak ditemukan';
        }

        return '';
    }

    /** Pendaftar yang ditolak panitia mengganti dokumennya; status kembali menunggu verifikasi. */
    public function unggahUlang(Request $request)
    {
        $mahasiswa = Mahasiswa::where('user_id', $request->user()->id)->first();
        abort_unless($mahasiswa && $mahasiswa->ditolak, 403, 'Unggah ulang hanya untuk pendaftaran yang ditolak panitia.');

        $request->validate(
            ['file_url' => 'mimes:jpeg,jpg,png,gif|required|max:2000'],
            [
                'file_url.mimes' => 'Format file tidak didukung, silahkan masukan format gambar: jpeg, jpg, atau png',
                'file_url.max' => 'Ukuran file tidak boleh lebih dari 2Mb',
                'file_url.required' => 'Foto tidak boleh kosong',
                'file_url.uploaded' => 'Foto KTM gagal diunggah. Ukurannya maksimal 2 MB: foto ulang KTM, atau kirim tangkapan layarnya.',
            ]
        );

        $gambar = $request->file('file_url');
        $lama = $mahasiswa->file_url;
        $mahasiswa->file_url = $gambar->storeAs('img/mahasiswa', Str::slug($request->user()->nim).'.'.$gambar->extension());
        $mahasiswa->alasan_tolak = null;
        $mahasiswa->ditolak_at = null;
        $mahasiswa->save();
        if ($lama && $lama !== $mahasiswa->file_url) {
            Storage::delete($lama);
        }

        return redirect('/')->with('status', 'Dokumen baru terkirim. Tunggu verifikasi panitia.');
    }

    public function create(Request $request)
    {
        // NIM yang diketik/ditempel dengan spasi atau tanda tetap diterima: hanya angkanya yang dipakai.
        $request->merge(['register_nim' => preg_replace('/\D/', '', (string) $request->input('register_nim'))]);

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
                'file_url.uploaded' => 'Foto KTM gagal diunggah. Ukurannya maksimal 2 MB: foto ulang KTM, atau kirim tangkapan layarnya.',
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
