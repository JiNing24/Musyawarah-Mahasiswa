<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // @aset('css/musma.css') -> /css/musma.css?v=<waktu ubah file>: browser otomatis mengambil versi baru setelah update.
        Blade::directive('aset', fn (string $path) => "<?php echo e(asset($path).'?v='.@filemtime(public_path($path))); ?>");

        // Cek nama dari NIM (halaman daftar). Banyak mahasiswa bisa tampil dengan IP yang sama (Wi-Fi kampus,
        // operator seluler), jadi batasnya cukup longgar untuk puluhan orang mengetik bersamaan, tetapi tetap
        // terlalu lambat untuk menyedot seluruh DPT dengan cepat.
        RateLimiter::for('cek-nim', fn (Request $r) => [
            Limit::perMinute(180)->by('cek-nim|'.$r->ip()),
            Limit::perDay(5000)->by('cek-nim-hari|'.$r->ip()),
        ]);
        RateLimiter::for('ganti-sandi', fn (Request $r) => Limit::perMinute(5)->by('ganti-sandi|'.($r->user()?->id ?: $r->ip())));
        RateLimiter::for('unggah-ulang', fn (Request $r) => Limit::perMinute(5)->by('unggah-ulang|'.($r->user()?->id ?: $r->ip())));
        RateLimiter::for('daftar', fn (Request $r) => Limit::perMinute(40)->by('daftar|'.$r->ip()));
        RateLimiter::for('vote', fn (Request $r) => Limit::perMinute(10)->by('vote|'.($r->user()?->id ?: $r->ip())));
    }
}
