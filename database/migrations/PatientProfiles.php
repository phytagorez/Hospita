<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
    $table->id();
    $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
    $table->string('no_rm')->unique();
    $table->string('nik', 16)->unique();
    $table->date('birth_date');
    $table->string('gender');
    $table->string('blood_type')->nullable();
    $table->string('phone', 20);
    $table->text('address');
    $table->timestamps();
};
