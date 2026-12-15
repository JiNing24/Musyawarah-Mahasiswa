<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Setara Laravel UI AuthenticatesUsers dengan username "nim":
 * 5 percobaan gagal per menit untuk pasangan NIM|IP (ThrottlesLogins), lalu diarahkan ke HOME ("/").
 */
class LoginController extends Controller
{
    private const MAKS_PERCOBAAN = 5;
    /** Gagal login maksimal per IP per menit (longgar untuk Wi-Fi kampus bersama). */
    const MAKS_GAGAL_PER_IP = 30;
    private const MENIT_KUNCI = 1;

    public function username()
    {
        return 'nim';
    }

    public function index()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            $this->username() => 'required|string',
            'password' => 'required|string',
        ]);

        $kunci = Str::transliterate(Str::lower($request->input($this->username())).'|'.$request->ip());

        // Batas kedua per IP: menahan penebakan sandi ke banyak NIM sekaligus dari satu perangkat.
        $kunciIp = 'login-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN) || RateLimiter::tooManyAttempts($kunciIp, self::MAKS_GAGAL_PER_IP)) {
            $tunggu = max(RateLimiter::availableIn($kunci), RateLimiter::availableIn($kunciIp));
            throw ValidationException::withMessages([
                $this->username() => 'Terlalu banyak percobaan login. Coba lagi dalam '.$tunggu.' detik.',
            ])->status(429);
        }

        if (Auth::attempt($request->only($this->username(), 'password'), $request->boolean('remember'))) {
            $request->session()->regenerate();
            RateLimiter::clear($kunci);

            return redirect()->intended('/');
        }

        RateLimiter::hit($kunci, self::MENIT_KUNCI * 60);
        RateLimiter::hit($kunciIp, 60);

        throw ValidationException::withMessages([
            $this->username() => 'NIM atau password salah.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
