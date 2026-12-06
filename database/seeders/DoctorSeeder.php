<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Polyclinic;
use Illuminate\Database\Seeder;

class DoctorSeeder extends Seeder
{
    public function run(): void
    {
        $doctors = [
            ['name' => 'dr. Rani Pratama (Contoh)', 'sip' => 'SIP-SIM-001', 'polyclinic' => 'SIMUMUM'],
            ['name' => 'drg. Bima Aditya (Contoh)', 'sip' => 'SIP-SIM-002', 'polyclinic' => 'SIMGIGI'],
            ['name' => 'dr. Maya Lestari (Contoh)', 'sip' => 'SIP-SIM-003', 'polyclinic' => 'SIMANAK'],
        ];

        foreach ($doctors as $doctor) {
            $polyclinic = Polyclinic::where('code', $doctor['polyclinic'])->firstOrFail();

            Doctor::firstOrCreate(['sip_number' => $doctor['sip']], [
                'name' => $doctor['name'],
                'polyclinic_id' => $polyclinic->id,
                'is_active' => true,
            ]);
        }
    }
}
