<?php

use App\Models\DoctorSchedule;
use App\Models\PatientProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('onboarding creates an RM without allowing role escalation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('patient.update'), ['nik' => '1234567890123456', 'birth_date' => '2000-01-01', 'gender' => 'female', 'blood_type' => 'O', 'phone' => '081234567890', 'address' => 'Jalan Mawar No. 1', 'role' => 'admin', 'no_rm' => 'FORGED'])->assertRedirect(route('dashboard'));
    $this->assertDatabaseHas('patient_profiles', ['user_id' => $user->id, 'nik' => '1234567890123456']);
    expect($user->fresh()->patientProfile->no_rm)->toStartWith('RM-')->not->toBe('FORGED');
    expect($user->fresh()->role)->toBe('patient');
});

test('identity fields are immutable but phone and address are editable', function () {
    $patient = PatientProfile::factory()->create();
    $this->actingAs($patient->user);

    $this->put(route('patient.update'), ['nik' => '1111111111111111', 'phone' => '089876543210', 'address' => 'Jalan Baru nomor 2'])->assertSessionHasErrors(['nik']);
    $this->put(route('patient.update'), ['phone' => '089876543210', 'address' => 'Jalan Baru nomor 2'])->assertRedirect(route('patient.profile'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('patient_profiles', ['id' => $patient->id, 'nik' => $patient->nik, 'phone' => '089876543210', 'address' => 'Jalan Baru nomor 2']);
});

test('onboarding rejects duplicate NIK and invalid identity values', function () {
    $patient = PatientProfile::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('patient.update'), ['nik' => $patient->nik, 'birth_date' => '2999-01-01', 'gender' => 'invalid', 'phone' => 'abc', 'address' => 'x'])->assertSessionHasErrors(['nik', 'birth_date', 'gender', 'phone', 'address']);
    $this->assertDatabaseCount('patient_profiles', 1);
});

test('patient search finds RM NIK and name with history', function (string $field) {
    $patient = PatientProfile::factory()->create();
    $search = $field === 'name' ? $patient->user->name : $patient->{$field};

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.patients.index', ['search' => $search]))->assertOk()->assertInertia(fn (Assert $page) => $page->has('patients.data', 1)->where('patients.data.0.id', $patient->id));
    $this->get(route('admin.patients.show', $patient))->assertOk();
})->with(['name', 'nik', 'no_rm']);

test('an admin can correct identity and contact information from the patient detail', function () {
    $patient = PatientProfile::factory()->create();
    $detail = route('admin.patients.show', $patient);
    $profileChanges = [
        'no_rm' => 'RM-12345678',
        'nik' => '1234567890123456',
        'birth_date' => '1996-02-29',
        'gender' => 'male',
        'blood_type' => 'AB',
        'phone' => '+628912345678',
        'address' => 'Jalan Mawar No. 20',
    ];

    $this->actingAs(User::factory()->admin()->create())->from($detail)
        ->patch(route('admin.patients.update', $patient), [
            ...$profileChanges,
            'name' => '  Siti Rahma  ',
            'email' => 'changed@example.com',
        ])->assertRedirect($detail)->assertSessionHasNoErrors();

    $this->assertDatabaseHas('patient_profiles', ['id' => $patient->id, 'user_id' => $patient->user_id, ...$profileChanges]);
    $this->assertDatabaseHas('users', ['id' => $patient->user_id, 'name' => 'Siti Rahma', 'email' => $patient->user->email]);

    $this->patch(route('admin.patients.update', $patient), ['phone' => '081234567899', 'nik' => $profileChanges['nik']])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('patient_profiles', ['id' => $patient->id, ...$profileChanges, 'phone' => '081234567899']);
});

test('a patient record correction requires an admin and valid unique identifiers', function () {
    $patient = PatientProfile::factory()->create();
    $other = PatientProfile::factory()->create();
    $route = route('admin.patients.update', $patient);

    $this->patch($route, ['name' => 'Siti Rahma'])->assertRedirect(route('login'));
    $this->actingAs($patient->user)->patch($route, ['name' => 'Siti Rahma'])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->patch($route, ['name' => '   '])->assertSessionHasErrors('name');
    $this->patch($route, ['name' => 'Siti Rahma', 'nik' => $other->nik, 'no_rm' => $other->no_rm, 'phone' => 'abc'])
        ->assertSessionHasErrors(['nik', 'no_rm', 'phone']);

    expect($patient->user->fresh()->name)->toBe($patient->user->name);
});

test('onboarding returns the patient to the date and session they chose', function () {
    $user = User::factory()->create();
    $date = today()->addDays(2);
    $schedule = DoctorSchedule::factory()->create(['day_of_week' => $date->dayOfWeek]);
    $booking = route('reservations.create', ['date' => $date->toDateString(), 'schedule' => $schedule->id]);
    $this->actingAs($user)->get($booking)->assertRedirect(route('patient.profile'));

    $this->put(route('patient.update'), [
        'nik' => '1234567890123456', 'birth_date' => '2000-01-01', 'gender' => 'female',
        'phone' => '081234567890', 'address' => 'Jalan Mawar No. 1',
    ])->assertRedirect($booking);

    $this->actingAs($user->fresh())->get($booking)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Patient/Booking')
        ->where('date', $date->toDateString())->where('scheduleId', $schedule->id));
});
