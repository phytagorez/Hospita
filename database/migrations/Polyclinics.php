<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
    $table->id();
    $table->string('name');
    $table->string('code', 10)->unique();
    $table->string('room_location');
    $table->unsignedInteger('base_admin_fee')->default(25000);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
};
