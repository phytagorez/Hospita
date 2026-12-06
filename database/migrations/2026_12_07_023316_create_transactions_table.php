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
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('admin_fee');
            $table->unsignedInteger('consultation_fee');
            $table->unsignedInteger('total_amount');
            $table->string('payment_method');
            $table->string('payment_status')->default('paid');
            $table->timestamp('paid_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
