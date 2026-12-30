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
        // Dikelompokkan per prodi (urutan prodi seperti data mahasiswa); di dalamnya NIM dari kecil ke besar.
        $kolom = $superadmin ? 9 : 8;
        $hasil = '';
        foreach (self::kelompokProdi(Mahasiswa::with('user.prodi')->get()) as $namaProdi => $anggota) {
            $belum = $anggota->filter(fn ($m) => $m->status === 'terdaftar' && ! $m->ditolak)->count();
            $ditolak = $anggota->filter(fn ($m) => $m->status === 'terdaftar' && $m->ditolak)->count();
            $ringkas = $anggota->count().' pendaftar · '.$belum.' belum dicek'.($ditolak ? ' · '.$ditolak.' ditolak' : '');
            $hasil .= '<tr class="grup-prodi"><td colspan="'.$kolom.'"><b>'.e($namaProdi).'</b><span>'.$ringkas.'</span></td></tr>';
            $no = 1;
            foreach ($anggota as $item) {
                $hasil .= $this->barisMahasiswa($item, $no++, $superadmin, $bisaResetSandi);
            }
        }

        return $hasil;
    }

    /**
     * Pendaftar per nama prodi. Urutan kelompok mengikuti kode prodi seperti data mahasiswa (Sipil 511, Arsitektur 521,
     * Mesin 531, Elektro 541, TI 551, Lingkungan 561, Industri 571); di dalamnya NIM urut sebagai angka.
     */
    public static function kelompokProdi($mahasiswa)
    {
        $kunciProdi = [];
        foreach (\App\Models\Prodi::all() as $p) {
            $k = sprintf('%02d%012d', strlen($p->kode_prodi), (int) $p->kode_prodi);
            $kunciProdi[$p->nama_prodi] = min($kunciProdi[$p->nama_prodi] ?? $k, $k);
        }

        return $mahasiswa
            ->groupBy(fn ($m) => $m->user->prodi->nama_prodi ?? 'Program Studi Tidak Diketahui')
            ->map(fn ($g) => $g->sortBy(fn ($m) => self::kunciNim($m->user->nim ?? ''))->values())
            ->sortBy(fn ($g, $nama) => $kunciProdi[$nama] ?? '99');
    }

    /** Kunci urut NIM sebagai angka (NIM 10 digit sebelum 12 digit). */
    public static function kunciNim(string $nim): string
    {
        return sprintf('%02d%s', strlen($nim), $nim);
    }

    /**
     * Rekap jumlah pendaftar yang diverifikasi per hari (00.00-23.59) selama masa registrasi di .env
     * (31 Desember - 4 Januari), beserta rinciannya. Hari di luar masa itu ikut dicantumkan bila ada verifikasi.
     * Untuk superadmin, admin, dan sekre.
     */
    public function eksporHarian()
    {
        $terverifikasi = Mahasiswa::with('user.prodi')->whereIn('status', ['terverifikasi', 'voted'])
            ->whereNotNull('verified_at')->get();
        $perHari = $terverifikasi->groupBy(fn ($m) => substr((string) $m->verified_at, 0, 10));

        $hari = [];
        $mulai = \Illuminate\Support\Carbon::parse(config('musma.registrasi_mulai'))->startOfDay();
        $tutup = \Illuminate\Support\Carbon::parse(config('musma.registrasi_tutup'))->startOfDay();
        for ($d = $mulai->copy(); $d->lte($tutup); $d->addDay()) {
            $hari[$d->toDateString()] = true;
        }
        foreach ($perHari->keys() as $tgl) {
            $hari[$tgl] = true;
        }
        ksort($hari);
        $label = fn ($tgl) => \Illuminate\Support\Carbon::parse($tgl)->locale('id')->translatedFormat('l, j F Y');

        $baris = [['Rekap verifikasi harian - Pemira Teknik 2026'], [], ['Tanggal', 'Jumlah terverifikasi']];
        $tebal = [0, 2];
        foreach (array_keys($hari) as $tgl) {
            $baris[] = [$label($tgl), (string) ($perHari->get($tgl)?->count() ?? 0)];
        }
        $tebal[] = count($baris);
        $baris[] = ['Total', (string) $terverifikasi->count()];
        $baris[] = [];
        $tebal[] = count($baris);
        $baris[] = ['Tanggal verifikasi', 'No', 'NIM', 'Nama', 'Program studi'];
        foreach (array_keys($hari) as $tgl) {
            $no = 1;
            $urut = ($perHari->get($tgl) ?? collect())->sortBy(fn ($m) => self::kunciNim($m->user->nim ?? ''));
            foreach ($urut as $m) {
                $baris[] = [$label($tgl), (string) $no++, $m->user->nim, $m->user->name, $m->user->prodi->nama_prodi ?? ''];
            }
        }

        $nama = 'rekap-verifikasi-'.now()->format('Ymd-Hi');
        if (\App\Support\Lembar::bisaXlsx()) {
            return response(\App\Support\Lembar::xlsx($baris, $tebal, [30, 20, 16, 36, 24], 'Rekap verifikasi'), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$nama.'.xlsx"',
                'Cache-Control' => 'no-store',
            ]);
        }

        return response(\App\Support\Lembar::csv($baris), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nama.'.csv"',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function barisMahasiswa(Mahasiswa $item, int $no, bool $superadmin, bool $bisaResetSandi): string
    {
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

        $output = '<tr>'.$pilih.'<td>'.$no.'</td><td>'.e($item->user->name).'</td><td>'.e($item->user->nim).'</td><td>'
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

        return $output.'</tr>';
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
