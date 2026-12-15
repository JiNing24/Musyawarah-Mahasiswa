<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') — Musyawarah Mahasiswa FT Udayana</title>
    <link rel="stylesheet" href="{{ asset('css/musma.css') }}">
</head>
<body class="halaman-error">
    <main class="kotak-error">
        <img src="{{ asset('img/logo-musma.png') }}" alt="Logo Musyawarah Mahasiswa Fakultas Teknik Universitas Udayana">
        <p class="error-kode">@yield('kode')</p>
        <h1>@yield('judul')</h1>
        <p>@yield('pesan')</p>
        <a class="tombol-error" href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
