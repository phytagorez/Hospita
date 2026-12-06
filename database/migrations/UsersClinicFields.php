<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
    $table->string('role')->default('patient');
    $table->string('google_id')->nullable()->unique();
    $table->string('avatar')->nullable();
};
