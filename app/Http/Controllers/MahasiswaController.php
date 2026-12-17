<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Role_model;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MahasiswaController extends Controller
{
    public function index()
    {
        return view('admin/mahasiswa/index');
    }

    /** Baris tabel (HTML) dimuat lewat AJAX; yang berstatus "terdaftar" tampil paling atas. */
    public function data(Request $request)
    {
        $admin = $request->user()->hasRole('admin');
        $mahasiswa = Mahasiswa::with('user.prodi')->orderByRaw("CASE WHEN status = 'terdaftar' THEN 0 ELSE 1 END")->orderBy('id', 'DESC')->get();
        $no = 1;
        $hasil = '';
        foreach ($mahasiswa as $item) {
            $selesai = in_array($item->status, ['terverifikasi', 'voted'], true);

            $output = '<tr><td>'.$no++.'</td><td>'.e($item->user->name).'</td><td>'.e($item->user->nim).'</td><td>'
                // nama prodi dari relasi (bukan daftar id tetap, yang salah setelah kode prodi 2026 ditambahkan)
                .e($item->user->prodi->nama_prodi ?? 'Program Studi Tidak Diketahui').'</td>';

            $output .= $selesai
                ? '<td><div class="tengah">&#10003;</div></td>'
                : '<td><a href="'.e($item->takeimage).'" target="_blank" rel="noopener"><img src="'.e($item->takeimage).'" alt="Dokumen '.e($item->user->nim).'" style="max-width:100px"></a></td>';

            $output .= '<td>'.($item->status == 'voted' ? 'Telah memilih' : 'Belum memilih').'</td><td>'.e($item->created_at).'</td>';

            // Sudah terverifikasi tetapi belum memilih: hanya admin yang boleh menghapus.
            $hapusTerverifikasi = $admin && $item->status === 'terverifikasi'
                ? ' <button class="btn-open-delete garis" type="button" data-id="'.$item->id.'">Hapus</button>'
                : '';
            $output .= $selesai
                ? '<td><div class="tengah">&#10003;'.$hapusTerverifikasi.'</div></td>'
                : '<td><div class="tengah"><button class="btn-open-verif" type="button" data-id="'.$item->id.'">Verif</button> '
                    .'<button class="btn-open-delete garis" type="button" data-id="'.$item->id.'">Hapus</button></div></td>';

            $hasil .= $output.'</tr>';
        }

        return $hasil;
    }

    public function verif(Request $request, Mahasiswa $mahasiswa)
    {
        $mahasiswa->status = 'terverifikasi';
        $mahasiswa->verified_at = date('Y-m-d');
        $mahasiswa->update();
    }

    /** Hapus pendaftaran: password dikosongkan agar NIM bisa mendaftar ulang. */
    public function destroy(Request $request, Mahasiswa $mahasiswa)
    {
        abort_if($mahasiswa->status === 'terverifikasi' && ! $request->user()->hasRole('admin'), 403,
            'Pendaftar yang sudah terverifikasi hanya bisa dihapus admin.');

        if ($mahasiswa->status === 'voted') {
            return response('Tidak bisa dihapus: mahasiswa ini sudah memilih. Reset suaranya dulu di menu Absen (admin).', 422);
        }

        $user = User::find($mahasiswa->user_id);
        $role = Role_model::find($mahasiswa->user_id);

        if ($user) {
            $user->password = null;
            $user->save();
        }

        Storage::delete($mahasiswa->file_url);
        $mahasiswa->delete();

        if ($role) {
            $role->delete();
        }
    }

    /** Tambahan kecil: dokumen disimpan privat, jadi admin melihatnya lewat rute ini. */
    public function berkas(Mahasiswa $mahasiswa)
    {
        abort_unless($mahasiswa->file_url && Storage::exists($mahasiswa->file_url), 404);

        return Storage::response($mahasiswa->file_url);
    }
}
