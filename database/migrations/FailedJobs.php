<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
    $table->id();
    $table->string('uuid')->unique();
    $table->string('connection');
    $table->string('queue');
    $table->longText('payload');
    $table->longText('exception');
    $table->timestamp('failed_at')->useCurrent();

    $table->index(['connection', 'queue', 'failed_at']);
};
