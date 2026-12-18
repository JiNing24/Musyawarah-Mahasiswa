@extends('auth')
@section('judul', 'Bantuan')
@section('kiri')
    <b>Lupa<br>Password?</b>
    <span>Bantuan akun Musyawarah Mahasiswa<br>Fakultas Teknik {{ now()->format('Y') }}</span>
@endsection
@section('isi')
    <h1>Hubungi Panitia</h1>
    <div class="s">Untuk NIM yang sudah mendaftar di web ini tetapi lupa password</div>
    <div class="pesan ok" role="note">Akun Pemira tahun lalu tidak berlaku di web ini. Jika Anda belum mendaftar tahun ini, cukup <a href="{{ route('register') }}">daftar sekarang</a> dengan password baru.</div>

    <ol class="langkah-bantuan">
        <li>Kirim pesan Telegram ke panitia dengan menekan tombol di bawah.</li>
        <li>Tulis <b>NIM</b> dan <b>nama lengkap</b>, lalu lampirkan foto <b>KTM/KRM/UKT</b> Anda agar panitia bisa memastikan akun itu milik Anda.</li>
        <li>Setelah dicek, panitia mereset password Anda menjadi <b>NIM Anda sendiri</b>.</li>
        <li>Login dengan NIM sebagai username <b>dan</b> password.</li>
    </ol>

    <a class="btn" href="https://t.me/I_KOMANG_DHIKA_PRABASWARA" target="_blank" rel="noopener">Chat Telegram @I_KOMANG_DHIKA_PRABASWARA</a>

    <p class="tautan-bawah">Sudah ingat password? <a href="{{ route('auth') }}">Login</a></p>
    <p class="tautan-bawah">Belum pernah mendaftar? <a href="{{ route('register') }}">Daftar sekarang</a></p>
@endsection
