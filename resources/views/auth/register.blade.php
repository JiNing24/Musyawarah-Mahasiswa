@extends('auth')
@section('judul', 'Daftar')
@section('kiri')
    <b>Registrasi<br>Pemilih</b>
    <span>Sistem E-Voting Pemira<br>Fakultas Teknik {{ now()->format('Y') }}</span>
@endsection
@section('isi')
    <h1>Buat Akun Baru</h1>
    <div class="s">Lengkapi data diri Anda untuk validasi</div>
    <form action="{{ route('register.create') }}" method="post" enctype="multipart/form-data" class="form" data-kirim-sekali>
        @csrf
        <div class="dua">
            <label>NIM <input name="register_nim" value="{{ old('register_nim') }}" inputmode="numeric" maxlength="12" autocomplete="username" data-nama-url="{{ route('autocomplete.fetch') }}" required></label>
            <label>Nama <input id="nama-otomatis" name="nama_hidden" readonly tabindex="-1" placeholder="Terisi otomatis dari DPT"></label>
        </div>
        <div class="dua">
            <label>Password <input type="password" name="register_password" autocomplete="new-password" required></label>
            <label>Ketik ulang password <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        </div>
        <label>Scan KTM/KRM/UKT <small style="font-weight:400;color:#999">(*Maks 2MB; JPG, PNG)</small>
            <input type="file" name="file_url" accept="image/jpeg,image/png,image/gif" data-pratinjau data-kecilkan required>
        </label>
        <div class="pratinjau" id="pratinjau" hidden>
            <div><span>Preview File:</span><button type="button">Hapus</button></div>
            <img alt="Pratinjau dokumen">
        </div>
        <button type="submit">Daftar sekarang</button>
    </form>
    <p class="tautan-bawah">Sudah punya akun? <a href="{{ route('auth') }}">Login</a></p>
    <p class="tautan-bawah">NIM sudah terdaftar tapi lupa password? <a href="{{ route('bantuan') }}">Hubungi panitia</a></p>
@endsection
