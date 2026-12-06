<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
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
};
