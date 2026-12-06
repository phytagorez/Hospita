<?php

use Illuminate\Database\Schema\Blueprint;

return static function (Blueprint $table): void {
    $table->id();
    $table->foreignId('reservation_id')->unique()->constrained()->restrictOnDelete();
    $table->unsignedInteger('admin_fee');
    $table->unsignedInteger('consultation_fee');
    $table->unsignedInteger('total_amount');
    $table->string('payment_method');
    $table->string('payment_status')->default('paid');
    $table->timestamp('paid_at');
    $table->timestamps();
};
