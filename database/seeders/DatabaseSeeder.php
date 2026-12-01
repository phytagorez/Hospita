<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (filled(config('services.clinic.admin_email')) && filled(config('services.clinic.admin_password'))) {
            User::firstOrCreate(['email' => config('services.clinic.admin_email')], [
                'name' => 'Admin Klinik', 'password' => config('services.clinic.admin_password'), 'role' => 'admin',
            ]);
        }
    }
}
