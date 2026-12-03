<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * membuka halaman auth/login serta menangani post /login dan post /logout.
 * model user dipakai untuk memeriksa akun. controller mengatur sesi masuk dan keluar.
 */
class AuthController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 3;

    private const LOGIN_LOCK_SECONDS = 60;

    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'googleEnabled' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'remember' => ['boolean']]);
        $throttleKey = 'clinic-login-failures:'.hash('sha256', Str::lower($data['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_FAILED_ATTEMPTS)) {
            $retryAfter = RateLimiter::availableIn($throttleKey);
            $message = "Terlalu banyak percobaan masuk. Coba lagi dalam {$retryAfter} detik.";

            if ($request->headers->has('X-Inertia')) {
                $request->session()->flash('error', $message);

                throw ValidationException::withMessages(['email' => $message]);
            }

            abort(429, $message, ['Retry-After' => (string) $retryAfter]);
        }

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], User::passwordAccountFilter(...)], $data['remember'] ?? false)) {
            $failures = RateLimiter::hit($throttleKey, self::LOGIN_LOCK_SECONDS);
            $message = 'Email atau kata sandi tidak sesuai.';

            if ($failures >= self::MAX_FAILED_ATTEMPTS) {
                $retryAfter = RateLimiter::availableIn($throttleKey);
                $message = "Terlalu banyak percobaan masuk. Coba lagi dalam {$retryAfter} detik.";
            }

            if (! $request->expectsJson()) {
                $request->session()->flash('error', $message);
            }

            throw ValidationException::withMessages(['email' => $message]);
        }
        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
