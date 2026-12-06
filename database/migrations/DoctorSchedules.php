<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
    $table->id();
    $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
    $table->unsignedTinyInteger('day_of_week');
    $table->time('start_time');
    $table->time('end_time');
    $table->unsignedSmallInteger('max_quota');
    $table->boolean('is_active')->default(true);
    $table->date('closed_date')->nullable();
    $table->timestamps();
    $table->index(['day_of_week', 'is_active']);
};
