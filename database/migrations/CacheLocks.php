<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
    $table->string('key')->primary();
    $table->string('owner');
    $table->bigInteger('expiration')->index();
};
