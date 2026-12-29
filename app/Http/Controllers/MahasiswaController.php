<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Role_model;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class MahasiswaController extends Controller
{
    public function index()
    {
        return view('admin/mahasiswa/index');
    }

    /** Baris tabel (HTML) dimuat lewat AJAX; yang berstatus "terdaftar" tampil paling atas. Tombol mengikuti peran. */
    public function data()
    {
        $superadmin = auth()->user()->hasRole('superadmin');
        $bisaResetSandi = auth()->user()->hasRole('superadmin|admin');
        // Urutan: belum dicek, lalu ditolak (menunggu unggah ulang), lalu sisanya.
        $mahasiswa = Mahasiswa::with('user.prodi')
            ->orderByRaw("CASE WHEN status = 'terdaftar' AND alasan_tolak IS NULL THEN 0 WHEN status = 'terdaftar' THEN 1 ELSE 2 END")
            ->orderBy('id', 'DESC')->get();
        $no = 1;
        $hasil = '';
        foreach ($mahasiswa as $item) {
            $selesai = in_array($item->status, ['terverifikasi', 'voted'], true);
            // Superadmin tetap melihat dokumen pendaftar terverifikasi agar bisa memeriksa verifikasi yang keliru.
            $tampilDokumen = ! $selesai || ($superadmin && $item->status === 'terverifikasi');

            // Kotak centang verifikasi massal: khusus superadmin, hanya di baris yang belum diverifikasi.
            $pilih = '';
            if ($superadmin) {
                $pilih = $item->status === 'terdaftar'
                    ? '<td><input type="checkbox" class="pilih-mhs" name="pilih[]" value="'.$item->id.'" data-ditolak="'.($item->ditolak ? 1 : 0).'" aria-label="Pilih NIM '.e($item->user->nim).'"></td>'
                    : '<td></td>';
            }

            $output = '<tr>'.$pilih.'<td>'.$no++.'</td><td>'.e($item->user->name).'</td><td>'.e($item->user->nim).'</td><td>'
                // nama prodi dari relasi (bukan daftar id tetap, yang salah setelah kode prodi 2026 ditambahkan)
                .e($item->user->prodi->nama_prodi ?? 'Program Studi Tidak Diketahui').'</td>';

            $output .= $tampilDokumen
                ? '<td><a href="'.e($item->takeimage).'" target="_blank" rel="noopener"><img src="'.e($item->takeimage).'" alt="Dokumen '.e($item->user->nim).'" style="max-width:100px"></a></td>'
                : '<td><span class="tanda-ok">&#10003; Sudah dicek</span></td>';

            $output .= '<td>'.($item->status == 'voted' ? 'Telah memilih' : 'Belum memilih').'</td><td>'.e($item->created_at).'</td>';

            $tombol = [];
            if ($item->status === 'terdaftar') {
                if ($item->ditolak) {
                    $tombol[] = '<span class="tanda-tolak">Ditolak: '.e($item->alasan_tolak).'</span>';
                }
                $tombol[] = '<button class="btn-open-verif" type="button" data-id="'.$item->id.'">Verif</button>';
                if (! $item->ditolak) {
                    $tombol[] = '<button class="btn-tolak garis" type="button" data-id="'.$item->id.'" data-nim="'.e($item->user->nim).'">Tolak</button>';
                }
                // Hapus pendaftaran (data ganda/iseng) hanya superadmin; panitia lain memakai Tolak.
                if ($superadmin) {
                    $tombol[] = '<button class="btn-open-delete garis" type="button" data-id="'.$item->id.'">Hapus</button>';
                }
            } else {
                $tombol[] = '<span class="tanda-ok">&#10003; '.($item->status === 'voted' ? 'Sudah memilih' : 'Terverifikasi').'</span>';
                if ($item->status === 'terverifikasi' && $superadmin) {
                    $tombol[] = '<button class="btn-batal-verif garis" type="button" data-id="'.$item->id.'">Batal verif</button>';
                    $tombol[] = '<button class="btn-open-delete garis" type="button" data-id="'.$item->id.'">Hapus</button>';
                }
            }
            if ($bisaResetSandi) {
                $tombol[] = '<button class="btn-reset-sandi garis" type="button" data-id="'.$item->id.'" data-nim="'.e($item->user->nim).'">Reset sandi</button>';
            }
            $output .= '<td><div class="aksi">'.implode('', $tombol).'</div></td>';

            $hasil .= $output.'</tr>';
        }

        return $hasil;
    }

    public function verif(Request $request, Mahasiswa $mahasiswa)
    {
        // Hanya pendaftar yang belum diverifikasi; mencegah status "voted" dikembalikan lalu memilih dua kali.
        if ($mahasiswa->status !== 'terdaftar') {
            return response('Mahasiswa ini sudah diverifikasi sebelumnya.', 422);
        }

        $mahasiswa->tandaiTerverifikasi();
    }

    /** Tolak pendaftaran dengan alasan; akun tetap ada, mahasiswa mengunggah ulang dokumen dari beranda. */
    public function tolak(Request $request, Mahasiswa $mahasiswa)
    {
        $request->validate(
            ['alasan' => ['required', 'string', 'max:200']],
            ['alasan.required' => 'Pilih atau tulis alasan penolakan.', 'alasan.max' => 'Alasan maksimal 200 karakter.']
        );
        if ($mahasiswa->status !== 'terdaftar') {
            return response('Hanya pendaftar yang belum diverifikasi yang bisa ditolak.', 422);
        }

        $mahasiswa->alasan_tolak = trim($request->input('alasan'));
        $mahasiswa->ditolak_at = now();
        $mahasiswa->update();

        return response('Pendaftaran ditolak. Mahasiswa akan melihat alasannya saat login dan bisa mengunggah ulang dokumen.');
    }

    /** Khusus superadmin: kembalikan pendaftar terverifikasi ke "terdaftar" (verifikasi keliru). */
    public function batalVerif(Mahasiswa $mahasiswa)
    {
        if ($mahasiswa->status !== 'terverifikasi') {
            return response('Hanya pendaftar terverifikasi yang belum memilih yang bisa dibatalkan verifikasinya.', 422);
        }

        $mahasiswa->status = 'terdaftar';
        $mahasiswa->verified_at = null;
        $mahasiswa->update();

        return response('Verifikasi dibatalkan. Status kembali "terdaftar".');
    }

    /** Admin/superadmin: sandi pemilih yang lupa direset menjadi 0000 (pemilih boleh menggantinya di menu Ganti sandi). */
    public function resetSandi(Mahasiswa $mahasiswa)
    {
        $user = User::findOrFail($mahasiswa->user_id);
        if ($user->hasRole('superadmin|admin|sekre')) {
            return response('Akun panitia tidak bisa direset dari sini. Gunakan php artisan musma:admin di server.', 422);
        }
        $user->password = Hash::make('0000');
        $user->save();

        return response('Sandi NIM '.$user->nim.' sudah direset menjadi 0000. Beri tahu mahasiswa lewat WhatsApp, lalu sarankan mengganti sandi di menu Ganti sandi.');
    }

    /** Hapus pendaftaran: password dikosongkan agar NIM bisa mendaftar ulang. */
    public function destroy(Mahasiswa $mahasiswa)
    {
        if ($mahasiswa->status === 'voted') {
            return response('Tidak bisa dihapus: mahasiswa ini sudah memilih. Reset suaranya dulu di menu Absen (admin).', 422);
        }
        if ($mahasiswa->status === 'terverifikasi' && ! auth()->user()->hasRole('superadmin')) {
            return response('Pendaftar terverifikasi hanya bisa dihapus oleh superadmin.', 403);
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
