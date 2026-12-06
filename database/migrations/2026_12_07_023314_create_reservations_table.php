<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! in_array(
            '2026_11_07_094212_create_clinic_tables',
            app(Migrator::class)->getRepository()->getRan(),
            true,
        );
    }

    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_code', 16)->unique();
            $table->foreignId('patient_id')->constrained('patient_profiles')->restrictOnDelete();
            $table->foreignId('schedule_id')->constrained('doctor_schedules')->restrictOnDelete();
            $table->date('reservation_date');
            $table->unsignedSmallInteger('queue_number');
            $table->text('complaint');
            $table->string('booking_type')->default('online');
            $table->string('status')->default('booked');
            $table->unsignedInteger('admin_fee');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();
            $table->unique(['schedule_id', 'reservation_date', 'queue_number'], 'session_queue_unique');
            $table->index(['patient_id', 'reservation_date', 'status']);
            $table->index(['reservation_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
