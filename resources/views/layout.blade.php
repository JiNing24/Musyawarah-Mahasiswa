<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Musyawarah Mahasiswa') — Musyawarah Mahasiswa FT Udayana</title>
    <link rel="icon" href="{{ asset('img/logo-musma.png') }}">
    <link rel="stylesheet" href="{{ asset('css/musma.css') }}">
    <script src="{{ asset('js/hitung.js') }}" defer></script>
    <script src="{{ asset('js/ui.js') }}" defer></script>
</head>
<body>
    @include('_nav', ['mode' => trim($__env->yieldContent('nav')) ?: 'admin'])

    @hasSection('penuh')
        @yield('penuh')
    @else
        <main>
            @if ($errors->any())
                <div class="pesan galat" role="alert">
                    <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('isi')
        </main>
    @endif

    <footer class="kaki" id="kontak">
        <span>Musyawarah Mahasiswa &middot; Fakultas Teknik Universitas Udayana</span>
        <span class="kontak">Kontak: Gilang Pradipta (+62 877-5455-7532)<br><a href="{{ route('bantuan') }}">Lupa password?</a></span>
    </footer>
    @yield('skrip')
</body>
</html>
