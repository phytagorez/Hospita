<?php

namespace Database\Seeders;

use App\Models\Doctor;
use Illuminate\Database\Seeder;

class DoctorScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $sessions = [
            'SIP-SIM-001' => ['days' => [1, 4], 'start' => '08:00:00', 'end' => '12:00:00'],
            'SIP-SIM-002' => ['days' => [2, 5], 'start' => '09:00:00', 'end' => '12:00:00'],
            'SIP-SIM-003' => ['days' => [3, 6], 'start' => '08:00:00', 'end' => '11:00:00'],
        ];

        foreach ($sessions as $sip => $session) {
            $doctor = Doctor::where('sip_number', $sip)->firstOrFail();

            foreach ($session['days'] as $day) {
                $doctor->schedules()->firstOrCreate([
                    'day_of_week' => $day,
                    'start_time' => $session['start'],
                    'end_time' => $session['end'],
                ], [
                    'max_quota' => 6,
                    'is_active' => true,
                ]);
            }
        }
    }
}
