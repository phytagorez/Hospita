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
        Schema::create('patient_profiles', function (Blueprint $table): void {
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
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_profiles');
    }
};
