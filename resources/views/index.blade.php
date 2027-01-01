@extends('layout')
@section('judul', 'Beranda')
@section('nav', 'home')
@section('penuh')
@php
    $nomor = fn ($i) => $i + 1;
    $foto = fn ($c) => \Illuminate\Support\Facades\Storage::disk('public')->exists($c->photo_url) ? asset('storage/'.$c->photo_url) : null;
@endphp
<section class="hero">
    <img class="lambang" src="{{ asset('img/lambang-putih.png') }}" alt="">
    <img class="ukiran-sudut kiri" src="{{ asset('img/ukiran-emas.png') }}" alt="">
    <img class="ukiran-sudut kanan" src="{{ asset('img/ukiran-emas.png') }}" alt="">
    <div class="hero-isi">
        <p class="eb">PEMIRA TEKNIK {{ now()->format('Y') }}</p>
        <h1>Musyawarah<br>Mahasiswa</h1>
        <span class="garis-tepi">Fakultas Teknik</span>
        <p class="univ">Universitas Udayana</p>
        @include('countdown', ['gelap' => true])
        <div class="tombol">
            <button type="button" class="t-utama" data-buka-alur>&#9776; Alur registrasi</button>
            <a href="#tentang" class="t-garis">Tentang Musyawarah Mahasiswa</a>
        </div>
    </div>
</section>

<section class="bagian" id="tentang">
    <div class="dalam">
        <h2 class="judul-bagian">Tentang Pemilihan</h2>
        <p class="sub-bagian">Mahasiswa Fakultas Teknik memilih dua pemimpin lewat e-voting. Satu suara menentukan arah masa depan Teknik.</p>
        <div class="dua-kartu">
            <div><span class="lambang-jenis smft" aria-hidden="true"></span><b>Ketua SMFT</b><p>Pemilihan langsung Ketua Senat Mahasiswa Fakultas Teknik (SMFT) sebagai lembaga eksekutif yang akan memimpin pergerakan dan kegiatan mahasiswa selama satu periode kedepan.</p></div>
            <div><span class="lambang-jenis bpmft" aria-hidden="true"></span><b>Ketua BPMFT</b><p>Pemilihan langsung Ketua Badan Perwakilan Mahasiswa Fakultas Teknik (BPMFT) sebagai lembaga legislatif yang memegang fungsi pengawasan, aspirasi, dan legislasi.</p></div>
        </div>
    </div>
</section>

<section class="bagian abu evoting" id="evoting">
    <div class="dalam pembuka" style="max-width:1000px">
        <h2 class="judul-bagian">E-Voting Center</h2>
        <p class="sub-bagian">Gunakan hak pilih Anda dengan bijak. Satu suara menentukan arah masa depan Teknik.</p>

        @include('countdown')

        @guest
            <div class="notif"><span class="titik">&#9679;</span>Silakan login dengan akun terverifikasi untuk memilih.
                <small><a href="{{ route('auth') }}">Login</a> atau <a href="{{ route('register') }}">daftar sekarang</a></small></div>
        @else
            @if (! $mahasiswa)
                <div class="notif"><span class="titik">&#9679;</span>Akun ini bukan akun pemilih.</div>
            @elseif ($mahasiswa->ditolak)
                <div class="notif tolak" role="alert"><span class="titik">&#9679;</span>Pendaftaran Anda ditolak panitia.
                    <small>Alasan: <b>{{ $mahasiswa->alasan_tolak }}</b>. Unggah ulang foto KTM/KRM/UKT yang jelas di bawah ini, lalu tunggu verifikasi.</small>
                    <form action="{{ url('unggah-ulang') }}" method="post" enctype="multipart/form-data" class="form" data-kirim-sekali>
                        @csrf
                        @error('file_url')<p class="galat-isian" role="alert">{{ $message }}</p>@enderror
                        <label>Scan KTM/KRM/UKT <small>(Maks 2MB; JPG, PNG)</small>
                            <input type="file" name="file_url" accept="image/jpeg,image/png,image/gif" data-kecilkan required>
                        </label>
                        <div class="aksi aksi-form"><button type="submit">Kirim ulang dokumen</button></div>
                    </form>
                </div>
            @elseif ($mahasiswa->status === 'terdaftar')
                <div class="notif"><span class="titik">&#9679;</span>Akun Anda sedang dalam proses verifikasi oleh panitia.
                    @if (session('status'))<small>{{ session('status') }}</small>@endif</div>
            @elseif ($mahasiswa->status === 'terverifikasi')
                <div class="notif gelap"><span class="titik">&#9679;</span>Akun Anda sudah terverifikasi.
                    <small>Pilih satu calon SMFT dan satu calon BPMFT, lalu kirim suara saat voting dibuka.</small></div>
            @else
                <div class="notif gelap"><span class="titik">&#9679;</span>Anda sudah memilih. Terima kasih.</div>
            @endif
        @endguest

        @php
            // Pilihan dan tombol kirim hanya untuk pemilih terverifikasi saat voting dibuka.
            $bisaVote = auth()->check() && $mahasiswa && $mahasiswa->status === 'terverifikasi'
                && now() >= $votingMulai && now() <= $votingTutup;
        @endphp
        <div style="text-align:left">
        @foreach (['SMFT' => [$smft, 'smft'], 'BPMFT' => [$bpmft, 'bpmft']] as $jenis => [$daftar, $nama])
            <div class="judul-jenis"><span class="tag">{{ $jenis }}</span><h3>Calon Ketua {{ $jenis }}</h3></div>
            <div class="deret jenis-{{ $nama }}">
                @forelse ($daftar as $i => $c)
                    <div class="calon">
                        {{-- Foto dari desainer sudah memuat bingkai, lambang, dan nomor: tampilkan utuh tanpa hiasan tambahan. --}}
                        <div class="bingkai{{ $foto($c) ? ' poster' : '' }}">
                            <span class="nomor" aria-label="Nomor {{ $nomor($i) }}">{{ $nomor($i) }}</span>
                            @if ($foto($c))
                                <img src="{{ $foto($c) }}" alt="Foto {{ $c->nama_panggilan }}">
                            @else
                                <svg viewBox="0 0 200 240" preserveAspectRatio="xMidYMax meet" role="img" aria-label="Foto belum tersedia"><circle cx="100" cy="92" r="40" fill="#5a2a29"/><path d="M20 240c0-52 36-84 80-84s80 32 80 84z" fill="#5a2a29"/></svg>
                            @endif
                        </div>
                        <h4>{{ $c->nama_panggilan }}</h4>
                        <button type="button" class="garis kecil btn-visimisi" data-id="{{ $c->id }}" data-url="{{ route('visimisi') }}">Visi dan misi</button>
                        @if ($bisaVote && $c->user_id === auth()->id())
                            {{-- Calon tetap memilih, tetapi tidak untuk dirinya sendiri. --}}
                            <label class="pilih diri" title="Anda tidak bisa memilih diri sendiri"><input type="radio" name="{{ $nama }}" value="{{ $c->id }}" disabled><span>Ini Anda</span></label>
                        @elseif ($bisaVote)
                            <label class="pilih"><input type="radio" name="{{ $nama }}" value="{{ $c->id }}" data-pilih="{{ $nama }}"><span>Pilih No. {{ $nomor($i) }}</span></label>
                        @endif
                    </div>
                @empty
                    <p class="hint">Belum ada calon {{ $jenis }}.</p>
                @endforelse
            </div>
        @endforeach
        </div>
        @if ($bisaVote)
            <div class="bar-kirim"><button type="button" id="kirim-suara" data-url="{{ route('vote') }}">Kirim suara</button></div>
        @endif
    </div>
</section>

<dialog class="alur" id="visimisi" aria-label="Visi dan misi calon">
    <div class="kepala"><span>Visi dan misi</span><button type="button" data-tutup aria-label="Tutup">&#10005;</button></div>
    <div id="isi-visimisi" style="padding:1rem 1.6rem 1.4rem;font-size:.85rem"></div>
</dialog>

<dialog class="alur" id="pesan-vote" aria-label="Hasil pengiriman suara">
    <div class="kepala"><span>Pemilihan</span><button type="button" data-tutup aria-label="Tutup">&#10005;</button></div>
    <p id="isi-pesan-vote" style="padding:1.4rem 1.6rem 0;font-weight:600"></p>
    <div class="kaki-alur"><button type="button" data-tutup>Tutup</button></div>
</dialog>

<dialog class="alur" id="alur" aria-labelledby="alur-judul">
    <div class="kepala"><span id="alur-judul">Alur Pemilihan Musyawarah Mahasiswa Fakultas Teknik</span><button type="button" data-tutup aria-label="Tutup">&#10005;</button></div>
    <ol>
        <li><b>1</b><div><h4>Registrasi</h4><p>Masuk ke web ini lalu klik <a href="{{ route('register') }}">Daftar</a> (jika belum memiliki akun), atau klik <a href="{{ route('auth') }}">Login</a> (jika sudah memiliki akun).<br>
            <strong>Registrasi: {{ $registrasiMulai->translatedFormat('j F Y') }} – {{ $registrasiTutup->translatedFormat('j F Y') }}.</strong></p></div></li>
        <li><b>2</b><div><h4>Verifikasi</h4><p>Lengkapi data diri dan unggah foto KTM/KRM/UKT untuk persyaratan verifikasi. Panitia akan memverifikasi akun Anda setelah registrasi.</p></div></li>
        <li><b>3</b><div><h4>Cek Status</h4><p>Login secara berkala untuk mengecek status verifikasi akun Anda pada panel di halaman utama (bagian E-Voting).</p></div></li>
        <li><b>4</b><div><h4>Pemilihan</h4><p>Jika akun sudah terverifikasi, Anda dapat melakukan pemilihan secara serempak pada tanggal <strong>{{ $teksVoting }}</strong>.</p></div></li>
    </ol>
    <div class="kaki-alur"><button type="button" data-tutup>Saya Mengerti</button></div>
</dialog>
@endsection
