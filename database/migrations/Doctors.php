<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
    $table->id();
    $table->foreignId('polyclinic_id')->constrained()->restrictOnDelete();
    $table->string('name');
    $table->string('sip_number')->unique();
    $table->string('photo')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
};
