@extends('auth')
@section('judul', 'Bantuan')
@section('kiri')
    <b>Lupa<br>Password?</b>
    <span>Bantuan akun Musyawarah Mahasiswa<br>Fakultas Teknik {{ now()->format('Y') }}</span>
@endsection
@section('isi')
    @php $bot = config('musma.telegram.bot'); @endphp
    <h1>Hubungi Panitia</h1>
    <div class="s">Untuk NIM yang sudah mendaftar di web ini tetapi lupa password</div>
    <div class="pesan ok" role="note">Akun Pemira tahun lalu tidak berlaku di web ini. Jika Anda belum mendaftar tahun ini, cukup <a href="{{ route('register') }}">daftar sekarang</a> dengan password baru.</div>

    <ol class="langkah-bantuan">
        <li>Tekan tombol di bawah untuk membuka chat Telegram {{ $bot ? 'bot bantuan' : 'panitia' }}.</li>
        <li>Kirim <b>screenshot atau file KTM</b> Anda, lalu tulis <b>NIM</b> dan <b>nama lengkap</b> di keterangan (caption). Contoh: <i>2505551056 I Made Contoh</i>.</li>
        <li>Panitia mencocokkan KTM dengan NIM dan nama. Jika sesuai, password Anda direset menjadi <b>NIM Anda sendiri</b>{{ $bot ? ' dan Anda diberi tahu lewat chat bot' : '' }}.</li>
        <li>Login dengan NIM sebagai username <b>dan</b> password.</li>
    </ol>

    @if ($bot)
        <a class="btn" href="https://t.me/{{ $bot }}" target="_blank" rel="noopener">Chat bot {{ '@'.$bot }}</a>
        <p class="tautan-bawah">Bot tidak membalas? Hubungi <a href="https://t.me/I_KOMANG_DHIKA_PRABASWARA" target="_blank" rel="noopener">@I_KOMANG_DHIKA_PRABASWARA</a></p>
    @else
        <a class="btn" href="https://t.me/I_KOMANG_DHIKA_PRABASWARA" target="_blank" rel="noopener">Chat Telegram @I_KOMANG_DHIKA_PRABASWARA</a>
    @endif

    <p class="tautan-bawah">Sudah ingat password? <a href="{{ route('auth') }}">Login</a></p>
    <p class="tautan-bawah">Belum pernah mendaftar? <a href="{{ route('register') }}">Daftar sekarang</a></p>
@endsection
