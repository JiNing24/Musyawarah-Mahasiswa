<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Support\Lembar;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Khusus superadmin (dijaga middleware role:superadmin di routes/web.php):
 * verifikasi tanpa bergantung pada admin, sebagai antisipasi admin curang atau lalai.
 */
class OtoritasSuperadminController extends Controller
{
    /** Verifikasi pendaftar yang dicentang. Yang sudah terverifikasi atau sudah memilih tidak disentuh. */
    public function massal(Request $request)
    {
        $data = $request->validate(
            ['ids' => ['required', 'array', 'max:5000'], 'ids.*' => ['integer']],
            ['ids.required' => 'Centang minimal satu pendaftar.']
        );

        $jumlah = 0;
        foreach (Mahasiswa::whereIn('id', $data['ids'])->where('status', 'terdaftar')->get() as $mahasiswa) {
            $mahasiswa->tandaiTerverifikasi();
            $jumlah++;
        }

        return response($jumlah.' pendaftar diverifikasi.');
    }

    /** Langkah 1 impor: baca NIM dari file lalu kelompokkan. Belum ada yang diubah. */
    public function imporPratinjau(Request $request)
    {
        $request->validate(
            ['berkas' => ['required', 'file', 'max:2048', 'extensions:xlsx,csv']],
            [
                'berkas.required' => 'Pilih file daftar NIM (.xlsx atau .csv).',
                'berkas.max' => 'Ukuran file maksimal 2 MB.',
                'berkas.extensions' => 'File harus berformat .xlsx atau .csv.',
            ]
        );

        try {
            $nims = Lembar::nimDariFile($request->file('berkas'));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        if ($nims === []) {
            return response()->json(['message' => 'Tidak ada NIM 10 digit di file ini.'], 422);
        }

        $pengguna = User::with('mahasiswa')->whereIn('nim', $nims)->get()->keyBy('nim');
        $hasil = ['cocok' => [], 'belum_daftar' => [], 'tidak_dikenal' => [], 'dilewati' => []];

        foreach ($nims as $nim) {
            $user = $pengguna->get($nim);
            $mhs = $user?->mahasiswa;
            if (! $user) {
                $hasil['tidak_dikenal'][] = $nim;
            } elseif (! $mhs) {
                $hasil['belum_daftar'][] = $nim;
            } elseif ($mhs->bisaDiverifikasiOtomatis()) {
                $hasil['cocok'][] = ['nim' => $nim, 'nama' => $user->name];
            } else {
                $alasan = match (true) {
                    $mhs->status === 'voted' => 'Sudah memilih',
                    $mhs->status === 'terverifikasi' => 'Sudah terverifikasi',
                    default => 'Sedang ditolak: '.$mhs->alasan_tolak,
                };
                $hasil['dilewati'][] = ['nim' => $nim, 'nama' => $user->name, 'alasan' => $alasan];
            }
        }

        return response()->json($hasil);
    }

    /** Langkah 2 impor: verifikasi NIM hasil pratinjau. Status diperiksa ulang karena bisa berubah sejak pratinjau. */
    public function imporJalankan(Request $request)
    {
        $data = $request->validate(
            ['nim' => ['required', 'array', 'max:20000'], 'nim.*' => ['string', 'digits:10']],
            ['nim.required' => 'Tidak ada pendaftar yang bisa diverifikasi dari file ini.']
        );

        $jumlah = 0;
        $calon = Mahasiswa::whereHas('user', fn ($q) => $q->whereIn('nim', $data['nim']))->get();
        foreach ($calon as $mahasiswa) {
            if ($mahasiswa->bisaDiverifikasiOtomatis()) {
                $mahasiswa->tandaiTerverifikasi();
                $jumlah++;
            }
        }

        return response($jumlah.' pendaftar diverifikasi lewat impor.');
    }

    /** Daftar pemilih (semua pendaftar) sebagai Excel. Tidak memuat pilihan calon: suara tetap rahasia. */
    public function ekspor()
    {
        $baris = [['No', 'NIM', 'Nama', 'Prodi', 'Status', 'Tanggal daftar', 'Tanggal verifikasi']];
        $no = 1;
        $semua = Mahasiswa::with('user.prodi')->get()->sortBy(fn ($m) => $m->user->nim ?? '')->values();
        foreach ($semua as $m) {
            $status = match (true) {
                $m->status === 'voted' => 'Sudah memilih',
                $m->status === 'terverifikasi' => 'Terverifikasi',
                $m->ditolak => 'Ditolak',
                default => 'Terdaftar',
            };
            $baris[] = [
                $no++,
                $m->user->nim ?? '',
                $m->user->name ?? '',
                $m->user->prodi->nama_prodi ?? '',
                $status,
                optional($m->created_at)->format('Y-m-d H:i'),
                $m->verified_at ? substr((string) $m->verified_at, 0, 10) : '',
            ];
        }

        $nama = 'pemilih-'.now()->format('Ymd-Hi');
        if (Lembar::bisaXlsx()) {
            return response(Lembar::xlsx($baris), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$nama.'.xlsx"',
                'Cache-Control' => 'no-store',
            ]);
        }

        return response(Lembar::csv($baris), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nama.'.csv"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
