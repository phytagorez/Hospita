<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

test('registration accepts account details before confirmation and leaves patient data for profile', function () {
    Event::fake([MessageSent::class]);
    $email = 'pasien@example.com';
    $credentials = [
        'name' => 'Nama Pasien',
        'email' => $email,
        'password' => 'kata-sandi-baru',
        'password_confirmation' => 'kata-sandi-baru',
    ];

    $this->post(route('registration.send'), ['email' => $email])->assertSessionHasErrors(['name', 'password']);
    $this->from(route('registration.create'))->post(route('registration.send'), $credentials)
        ->assertRedirect(route('registration.create'))
        ->assertSessionHas('success');
    $this->assertDatabaseMissing('users', ['email' => $email]);

    $message = Event::dispatched(MessageSent::class)->sole()[0]->message;
    expect($message->getTo()[0]->getAddress())->toBe($email);
    expect($message->getTextBody())->not->toContain($credentials['password']);
    preg_match('~(/daftar/konfirmasi\?\S+)~', $message->getTextBody(), $matches);
    $link = $matches[1];

    $this->get($link)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Auth/AccountAccess')->where('mode', 'confirm')->where('email', $email));
    $this->post($link, ['name' => 'Nama lain', 'email' => 'lain@example.com', 'role' => 'admin'])
        ->assertRedirect(route('dashboard'));

    $user = User::where('email', $email)->sole();
    expect($user->name)->toBe('Nama Pasien');
    expect($user->role)->toBe('patient');
    expect($user->email_verified_at)->not->toBeNull();
    expect(Hash::check($credentials['password'], $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseCount('patient_profiles', 0);
    $this->get(route('dashboard'))->assertRedirect(route('patient.profile'));
});

test('registration confirmation requires the session that submitted the form', function () {
    $link = URL::temporarySignedRoute('registration.complete', now()->addMinutes(30), ['registration' => 'different-browser'], absolute: false);

    $this->get($link)->assertRedirect(route('registration.create'))->assertSessionHas('error');
    $this->post($link)->assertRedirect(route('registration.create'))->assertSessionHas('error');
    $this->assertDatabaseCount('users', 0);
    $this->assertGuest();
});

test('registration needs a signed email link and creates only a verified patient', function () {
    $email = 'pasien@example.com';
    $this->assertDatabaseMissing('users', ['email' => $email]);
    $this->post(route('registration.store', ['email' => $email]))->assertForbidden();

    $link = URL::temporarySignedRoute('registration.complete', now()->addMinutes(30), ['email' => $email], absolute: false);
    $this->get($link)->assertOk();
    $this->post($link, ['name' => 'Nama Pasien', 'role' => 'admin', 'password' => 'kata-sandi-baru', 'password_confirmation' => 'kata-sandi-baru'])
        ->assertRedirect(route('dashboard'));

    $user = User::where('email', $email)->sole();
    expect($user->role)->toBe('patient');
    expect($user->email_verified_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
});

test('a password reset replaces the password and consumes the reset token', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success');
    $notice = Notification::sent($user, ResetPassword::class)->sole();
    $data = ['email' => $user->email, 'token' => $notice->token, 'password' => 'kata-sandi-baru', 'password_confirmation' => 'kata-sandi-baru'];

    $this->post(route('password.update'), $data)->assertRedirect(route('login'));
    expect(Hash::check('kata-sandi-baru', $user->fresh()->password))->toBeTrue();
    $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'kata-sandi-baru'])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('Google accounts do not receive password reset links', function () {
    Notification::fake();
    $user = User::factory()->create(['google_id' => 'google-test-account']);

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success');
    Notification::assertNothingSent();
});
