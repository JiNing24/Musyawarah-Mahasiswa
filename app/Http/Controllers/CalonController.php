<?php

namespace App\Http\Controllers;

use App\Models\Calon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CalonController extends Controller
{
    public function index()
    {
        $calon = Calon::all();
        $prodi = Calon::with('prodi')->get();

        return view('admin/calon/index', ['calon' => $calon, 'prodi' => $prodi]);
    }

    public function create()
    {
        return view('admin/calon/create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nim' => 'required|exists:users,nim',
            'nama_panggilan' => 'required',
            'visi' => 'required',
            'misi' => 'required',
            'jenis_calon' => 'required|in:SMFT,BPMFT',
            'photo_url' => 'required|file|image|max:2000',
        ], [
            'nim.exists' => 'NIM tidak ditemukan di DPT. Calon harus mahasiswa yang terdaftar di DPT.',
        ]);

        $calon = new Calon;
        $calon->user_id = User::select('id')->where('nim', $request->nim)->first()->id;
        $calon->nama_panggilan = $request->nama_panggilan;
        $calon->visi = $request->visi;
        $calon->misi = $request->misi;
        $calon->jenis_calon = $request->jenis_calon;

        $slug = Str::slug($request->nama_panggilan);
        if ($request->file('photo_url')) {
            $gambar = $request->file('photo_url');
            $calon->photo_url = $gambar->storeAs('img/calon', $slug.'-'.Str::lower(Str::random(8)).'.'.$gambar->extension(), 'public');
        }
        $calon->save();

        return redirect('admin/calon');
    }

    /** Pencarian nama berdasarkan NIM untuk formulir calon (potongan HTML). */
    public function fetch(Request $request)
    {
        $nim = (string) $request->get('query');
        // Hanya NIM persis (tanpa wildcard % / _), agar daftar DPT tidak bisa disedot.
        if (preg_match('/^\d{10,12}$/', $nim)) {
            $data = User::select('nim', 'name')->where('nim', $nim)->get();
            $output = '<span>Mahasiswa : </span> <ul class="ids">';
            foreach ($data as $row) {
                $output .= '<li><a href="#">'.e($row->nim).' - '.e($row->name).'</a></li>';
            }
            return $output.'</ul>';
        }

        return '';
    }

    public function edit(Calon $calon)
    {
        $prodi = Calon::with('prodi')->get();

        return view('admin/calon/edit', ['calon' => $calon, 'prodi' => $prodi]);
    }

    public function update(Request $request, Calon $calon)
    {
        $request->validate([
            'user_id' => 'required',
            'nama_panggilan' => 'required',
            'visi' => 'required',
            'misi' => 'required',
            'jenis_calon' => 'required|in:SMFT,BPMFT',
            'photo_url' => 'nullable|file|image|max:2000',
        ]);

        $slug = Str::slug($request->nama_panggilan);
        if ($request->file('photo_url')) {
            Storage::disk('public')->delete($calon->photo_url);
            $gambar = $request->file('photo_url');
            $calon->photo_url = $gambar->storeAs('img/calon', $slug.'-'.Str::lower(Str::random(8)).'.'.$gambar->extension(), 'public');
        }

        $calon->user_id = $request->user_id;
        $calon->nama_panggilan = $request->nama_panggilan;
        $calon->visi = $request->visi;
        $calon->misi = $request->misi;
        $calon->jenis_calon = $request->jenis_calon;

        $calon->update();

        return redirect('admin/calon');
    }

    public function destroy(Calon $calon)
    {
        if (\App\Models\Suara::where('calon_id', $calon->id)->exists()) {
            return back()->withErrors(['calon' => 'Calon ini sudah memiliki suara sehingga tidak bisa dihapus.']);
        }

        Storage::disk('public')->delete($calon->photo_url);
        $calon->delete();

        return redirect('/admin/calon');
    }
}
