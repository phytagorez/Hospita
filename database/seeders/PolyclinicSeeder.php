<?php

namespace Database\Seeders;

use App\Models\Polyclinic;
use Illuminate\Database\Seeder;

class PolyclinicSeeder extends Seeder
{
    public function run(): void
    {
        $polyclinics = [
            'SIMUMUM' => ['name' => 'Umum (Contoh)', 'room_location' => 'Ruang 101'],
            'SIMGIGI' => ['name' => 'Gigi (Contoh)', 'room_location' => 'Ruang 102'],
            'SIMANAK' => ['name' => 'Anak (Contoh)', 'room_location' => 'Ruang 103'],
        ];

        foreach ($polyclinics as $code => $attributes) {
            Polyclinic::firstOrCreate(['code' => $code], [
                ...$attributes,
                'base_admin_fee' => 25000,
                'is_active' => true,
            ]);
        }
    }
}
