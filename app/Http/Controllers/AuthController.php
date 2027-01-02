<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('modul');
        }

        return view('layouts.auth.login');
    }

    public function loginproses(AuthRequest $request)
    {
        $login = $request->string('login')->toString();
        $throttleKey = Str::transliterate(Str::lower($login).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
            $lockedUser = User::where($field, $login)->first();

            if ($lockedUser) {
                ActivityLog::record(
                    $lockedUser,
                    'security',
                    'Login diblokir sementara (Rate Limit)',
                    "Terlalu banyak percobaan login gagal dari IP {$request->ip()}. Diblokir {$seconds} detik.",
                    'danger',
                );
            }

            return back()
                ->withErrors(['login' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik."])
                ->onlyInput('login');
        }

        $credentials = $request->credentials();

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $device = ActivityLog::parseUserAgent($request->userAgent())['label'];
            ActivityLog::record(
                Auth::user(),
                'auth',
                'Login berhasil',
                "Masuk ke sistem melalui {$device}.",
                'accent',
            );

            return redirect()->intended(route('modul'));
        }

        RateLimiter::hit($throttleKey, 60);

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $existingUser = User::where($field, $login)->first();

        if ($existingUser) {
            ActivityLog::record(
                $existingUser,
                'security',
                'Percobaan login gagal',
                'Password salah saat mencoba masuk ke akun.',
                'danger',
            );
        }

        return back()
            ->withErrors(['login' => 'Username/email atau password salah.'])
            ->onlyInput('login');
    }

    public function register()
    {
        if (Auth::check()) {
            return redirect()->route('modul');
        }

        return view('layouts.auth.register');
    }

    public function registerproses(AuthRequest $request)
    {
        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'roles' => 'staff',
            'password' => $validated['password'],
        ]);

        return redirect()->route('login')->with('success', 'Registrasi berhasil! Silakan login dengan akun Anda.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            ActivityLog::record(
                Auth::user(),
                'auth',
                'Logout dari sistem',
                'Pengguna keluar dari sesi aktif.',
                'info',
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }
}
