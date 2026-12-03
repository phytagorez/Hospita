<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * mengelola formulir daftar, konfirmasi email, dan pemulihan kata sandi pada auth/accountaccess.
 * rute pendaftaran dan pemulihan memperbarui model user setelah verifikasi yang sesuai.
 */
class AccountAccessController extends Controller
{
    private const PENDING_REGISTRATION = 'pending_registration';

    private const REGISTRATION_LINK_ERROR = 'Buka tautan terbaru di browser yang Anda gunakan untuk mendaftar, atau isi kembali formulir pendaftaran.';

    public function register(): Response
    {
        return Inertia::render('Auth/AccountAccess', ['mode' => 'register', 'action' => route('registration.send', absolute: false)]);
    }

    public function sendRegistration(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);
        $email = Str::lower($data['email']);

        if (! User::where('email', $email)->exists()) {
            $token = Str::random(40);
            $link = rtrim(config('app.url'), '/').URL::temporarySignedRoute(
                'registration.complete', now()->addMinutes(30), ['registration' => $token], absolute: false,
            );

            Mail::raw("Buka tautan ini di browser yang Anda gunakan untuk mendaftar Hospia:\n\n{$link}\n\nTautan berlaku 30 menit. Abaikan email ini jika Anda tidak meminta pendaftaran.", function ($message) use ($email): void {
                $message->to($email)->subject('Buat akun Hospia');
            });

            $request->session()->put(self::PENDING_REGISTRATION, [
                'token' => $token,
                'name' => $data['name'],
                'email' => $email,
                'password' => Hash::make($data['password']),
            ]);
        }

        return back()->with('success', 'Jika email dapat didaftarkan, tautan konfirmasi akan dikirim. Buka tautan di browser ini.');
    }

    public function completeRegistration(Request $request): Response|RedirectResponse
    {
        $isConfirmation = $request->query->has('registration');
        $pending = $this->pendingRegistration($request);

        if ($isConfirmation && $pending === null) {
            return redirect()->route('registration.create')->with('error', self::REGISTRATION_LINK_ERROR);
        }

        return Inertia::render('Auth/AccountAccess', [
            'mode' => $isConfirmation ? 'confirm' : 'complete',
            'action' => $request->getRequestUri(),
            'email' => $pending['email'] ?? $request->query('email'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pending = $this->pendingRegistration($request);

        if ($request->query->has('registration') && $pending === null) {
            return redirect()->route('registration.create')->with('error', self::REGISTRATION_LINK_ERROR);
        }

        $credentials = $pending ?? $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);

        try {
            $user = new User([
                'name' => $credentials['name'],
                'email' => $pending['email'] ?? $request->query('email'),
                'password' => $credentials['password'],
                'role' => 'patient',
            ]);
            $user->setAttribute('email_verified_at', now());
            $user->save();
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('login')->with('error', 'Email ini sudah terdaftar. Masuk atau atur ulang kata sandi.');
        }

        Auth::login($user);
        $request->session()->forget(self::PENDING_REGISTRATION);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** @return array{token: string, name: string, email: string, password: string}|null */
    private function pendingRegistration(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING_REGISTRATION);

        return $pending !== null && $request->query('registration') === $pending['token'] ? $pending : null;
    }

    public function forgot(): Response
    {
        return Inertia::render('Auth/AccountAccess', ['mode' => 'forgot', 'action' => route('password.email', absolute: false)]);
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $email = Str::lower($request->validate(['email' => ['required', 'email', 'max:254']])['email']);
        Password::sendResetLink(['email' => $email, User::passwordAccountFilter(...)]);

        return back()->with('success', 'Jika akun menggunakan kata sandi, tautan pemulihan akan dikirim ke email Anda.');
    }

    public function reset(Request $request, string $token): Response
    {
        return Inertia::render('Auth/AccountAccess', ['mode' => 'reset', 'action' => route('password.update', absolute: false), 'token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);
        $data['email'] = Str::lower($data['email']);
        $status = Password::reset([...$data, User::passwordAccountFilter(...)], function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.']);
        }

        return redirect()->route('login')->with('success', 'Kata sandi diperbarui. Silakan masuk kembali.');
    }
}
