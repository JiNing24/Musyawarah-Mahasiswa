<?php

namespace App\Http\Controllers;

use App\Models\Calon;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Suara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MainController extends Controller
{
    /** Jadwal dibaca dari config/musma.php (diatur lewat .env). */
    private static function waktu(string $kunci): \Carbon\CarbonImmutable
    {
        return \Carbon\CarbonImmutable::parse(config('musma.'.$kunci), config('app.timezone'));
    }

    /** Kalimat jadwal voting, mis. "5 Januari 2027 pukul 06.00 - 18.00". */
    public static function teksVoting(): string
    {
        $a = self::waktu('voting_mulai');
        $b = self::waktu('voting_tutup');

        return $a->isSameDay($b)
            ? $a->translatedFormat('j F Y').' pukul '.$a->format('H.i').' - '.$b->format('H.i')
            : $a->translatedFormat('j F Y').' pukul '.$a->format('H.i').' sampai '.$b->translatedFormat('j F Y').' pukul '.$b->format('H.i');
    }

    public function index()
    {
        $id_user = Auth::id();
        $smft = Calon::where('jenis_calon', 'SMFT')->get();
        $bpmft = Calon::where('jenis_calon', 'BPMFT')->get();

        $mahasiswa = Mahasiswa::where('user_id', $id_user)->first();

        $data = [
            'smft' => $smft,
            'bpmft' => $bpmft,
            'mahasiswa' => $mahasiswa,
            'registrasiMulai' => self::waktu('registrasi_mulai'),
            'registrasiTutup' => self::waktu('registrasi_tutup'),
            'votingMulai' => self::waktu('voting_mulai'),
            'votingTutup' => self::waktu('voting_tutup'),
            'teksVoting' => self::teksVoting(),
        ];

        if (Auth::check() && $mahasiswa) {
            $data['suara'] = Suara::where('mahasiswa_id', $mahasiswa->id)->get();
        }

        return view('index', $data);
    }

    /** Visi dan misi calon, dikembalikan sebagai potongan HTML (dipanggil lewat AJAX). */
    public function misi(Request $request)
    {
        $output = '';
        foreach (Calon::where('id', $request->id)->get() as $item) {
            $output .= '<div class="visimisi"><h4>VISI</h4><div>'.nl2br(e($item->visi)).'</div></div>'
                .'<div class="visimisi"><h4>MISI</h4><div>'.nl2br(e($item->misi)).'</div></div>';
        }

        return $output;
    }

    public function vote(Request $request)
    {
        $sekarang = now();

        if (! Auth::check()) {
            return 'Vote gagal, Silahkan Login Dengan Akun Terverifikasi';
        }

        if ($sekarang < self::waktu('voting_mulai') || $sekarang > self::waktu('voting_tutup')) {
            return 'Vote hanya dapat dilakukan pada tanggal '.self::teksVoting();
        }

        $mahasiswa = Mahasiswa::where('user_id', Auth::id())->first();

        if (! $mahasiswa) {
            return 'Vote Gagal, Maaf Anda Belum Terverifikasi';
        }

        if ($mahasiswa->status === 'voted') {
            return 'Vote Gagal, Anda Sudah Melakukan Vote';
        }

        if ($mahasiswa->status !== 'terverifikasi') {
            return 'Vote Gagal, Maaf Anda Belum Terverifikasi';
        }

        if (! isset($request->smft) || ! isset($request->bpmft)) {
            return 'Silahkan pilih salah satu calon ketua SMFT dan BPMFT ';
        }

        // Jangan percaya isi form dari browser: pilihan harus 1 calon SMFT dan 1 calon BPMFT yang ada.
        $smft = is_scalar($request->smft) ? Calon::whereKey($request->smft)->where('jenis_calon', 'SMFT')->value('id') : null;
        $bpmft = is_scalar($request->bpmft) ? Calon::whereKey($request->bpmft)->where('jenis_calon', 'BPMFT')->value('id') : null;
        if (! $smft || ! $bpmft) {
            return 'Vote Gagal, Pilihan calon tidak valid';
        }

        // Calon tetap punya hak pilih, tetapi tidak boleh memilih dirinya sendiri.
        if (Calon::whereKey([$smft, $bpmft])->where('user_id', Auth::id())->exists()) {
            return 'Vote Gagal, Anda tidak bisa memilih diri sendiri';
        }

        try {
            return DB::transaction(function () use ($mahasiswa, $smft, $bpmft) {
                // Baca ulang dengan kunci baris agar dua permintaan serentak tidak sama-sama lolos.
                $terkini = Mahasiswa::whereKey($mahasiswa->id)->lockForUpdate()->first();
                if ($terkini->status === 'voted') {
                    return 'Vote Gagal, Anda Sudah Melakukan Vote';
                }

                $terkini->status = 'voted';
                $terkini->save();

                $this->saveVote($terkini->id, $smft);
                $this->saveVote($terkini->id, $bpmft);

                return 'Vote Disimpan, Terima kasih telah memilih';
            });
        } catch (\Exception $e) {
            return 'Terjadi kesalahan saat menyimpan vote. Silahkan coba lagi.';
        }
    }

    private function saveVote($mahasiswaId, $calonId)
    {
        $suara = new Suara();
        $suara->mahasiswa_id = $mahasiswaId;
        $suara->calon_id = $calonId;
        $suara->save();
    }

    public function chart()
    {
        $rekap = [];

        foreach (['SMFT', 'BPMFT'] as $jenis) {
            foreach (Calon::where('jenis_calon', $jenis)->cursor() as $calon) {
                $prodis = [];
                $prodisValues = [];
                // Satu prodi bisa punya beberapa kode (mis. 551 dan 30911): digabung per nama.
                foreach (Prodi::orderBy('id')->get()->groupBy('nama_prodi') as $nama => $kelompok) {
                    $jumlah = DB::table('suaras')
                        ->join('mahasiswas', 'suaras.mahasiswa_id', '=', 'mahasiswas.id')
                        ->join('users', 'mahasiswas.user_id', '=', 'users.id')
                        ->where('suaras.calon_id', '=', $calon->id)
                        ->whereIn('users.prodi_id', $kelompok->pluck('id'))
                        ->count();

                    $prodis[] = $nama;
                    $prodisValues[] = $jumlah;
                }
                $rekap[$jenis][$calon->nama_panggilan]['prodis'] = $prodis;
                $rekap[$jenis][$calon->nama_panggilan]['prodi_value'] = $prodisValues;
            }
        }

        return json_encode($rekap);
    }

    public function logout()
    {
        Auth::logout();

        return redirect()->route('home');
    }
}
