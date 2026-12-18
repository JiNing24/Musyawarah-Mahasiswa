@extends('auth')
@section('judul', 'Masuk')
@section('kiri')
    <b>Musyawarah Mahasiswa<br>{{ now()->format('Y') }}</b>
    <span>E-Voting Pemilihan Ketua SMFT dan BPMFT</span>
@endsection
@section('isi')
    <h1>Selamat Datang</h1>
    <div class="s">Silakan login untuk melanjutkan</div>
    <form action="{{ route('login') }}" method="post" class="form">
        @csrf
        <div class="dua">
            <label>NIM
                <input name="nim" value="{{ old('nim') }}" placeholder="NIM" autocomplete="username" autofocus required>
            </label>
            <label>Password
                <input type="password" name="password" placeholder="Password" autocomplete="current-password" required>
            </label>
        </div>
        <button type="submit">Masuk aplikasi</button>
    </form>
    <p class="tautan-bawah">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
    <p class="tautan-bawah">Lupa password? <a href="{{ route('bantuan') }}">Hubungi panitia</a></p>
@endsection
