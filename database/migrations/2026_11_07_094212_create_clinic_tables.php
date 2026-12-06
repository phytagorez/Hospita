<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', require __DIR__.'/UsersClinicFields.php');
        Schema::create('patient_profiles', require __DIR__.'/PatientProfiles.php');
        Schema::create('polyclinics', require __DIR__.'/Polyclinics.php');
        Schema::create('doctors', require __DIR__.'/Doctors.php');
        Schema::create('doctor_schedules', require __DIR__.'/DoctorSchedules.php');
        Schema::create('reservations', require __DIR__.'/Reservations.php');
        Schema::create('transactions', require __DIR__.'/Transactions.php');
    }

    public function down(): void
    {
        foreach (['transactions', 'reservations', 'doctor_schedules', 'doctors', 'polyclinics', 'patient_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['role', 'google_id', 'avatar']);
        });
    }
};
