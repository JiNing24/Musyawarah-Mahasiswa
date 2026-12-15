<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Musyawarah Mahasiswa') — Musyawarah Mahasiswa FT Udayana</title>
    <link rel="icon" href="{{ asset('img/logo-musma.png') }}">
    <link rel="stylesheet" href="{{ asset('css/musma.css') }}">
    <script src="{{ asset('js/ui.js') }}" defer></script>
</head>
<body class="auth">
    <div class="auth-latar">
        <img class="ornamen kiri" src="{{ asset('img/ukiran.png') }}" alt="">
        <img class="ornamen kanan" src="{{ asset('img/ukiran.png') }}" alt="">
        <a href="{{ route('home') }}" aria-label="Beranda Musyawarah Mahasiswa"><img class="auth-logo" src="{{ asset('img/logo-musma.png') }}" alt="Logo Musyawarah Mahasiswa Fakultas Teknik Universitas Udayana"></a>
        <div class="auth-panel">
            <div class="auth-kartu">
                <div class="kiri">@yield('kiri')</div>
                <div class="kanan">
                    @if (session('ok'))<div class="pesan ok" role="status">{{ session('ok') }}</div>@endif
                    @if ($errors->any())
                        <div class="pesan galat" role="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                    @endif
                    @yield('isi')
                </div>
            </div>
        </div>
    </div>
</body>
</html>
