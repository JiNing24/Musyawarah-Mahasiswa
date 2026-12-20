@extends('auth')
@section('judul', 'Bantuan')
@section('kiri')
    <b>Lupa<br>Password?</b>
    <span>Bantuan akun Musyawarah Mahasiswa<br>Fakultas Teknik {{ now()->format('Y') }}</span>
@endsection
@section('isi')
    <h1>Hubungi Panitia</h1>
    <div class="s">Untuk NIM yang sudah mendaftar di web ini tetapi lupa password</div>

    <ol class="langkah-bantuan">
        <li>Tekan tombol <b>Contact Person</b> di bawah untuk chat WhatsApp dengan Gilang Pradipta.</li>
        <li>Tulis <b>NIM</b> dan <b>nama lengkap</b>, lalu lampirkan foto <b>KTM/KRM/UKT</b> Anda agar panitia bisa memastikan akun itu milik Anda.</li>
        <li>Setelah dicek, panitia mereset password Anda dan memberi tahu <b>password sementara</b> lewat WhatsApp.</li>
        <li>Login dengan NIM dan password sementara itu. Setelah masuk, sebaiknya ganti password di menu <b>Ganti sandi</b>.</li>
    </ol>

    @php $pesanWa = rawurlencode("Halo Kak Gilang, saya lupa password Pemira Teknik.\nNIM: \nNama lengkap: \n(foto KTM/KRM/UKT saya lampirkan)"); @endphp
    <a class="btn" href="https://wa.me/6287754557532?text={{ $pesanWa }}" target="_blank" rel="noopener">Contact Person: Gilang Pradipta</a>

    <p class="tautan-bawah">Sudah ingat password? <a href="{{ route('auth') }}">Login</a></p>
    <p class="tautan-bawah">Belum pernah mendaftar? <a href="{{ route('register') }}">Daftar sekarang</a></p>
@endsection
