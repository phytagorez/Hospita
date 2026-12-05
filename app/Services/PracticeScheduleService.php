<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PracticeScheduleService
{
    /** @param array<string, mixed> $data */
    public function save(DoctorSchedule $schedule, array $data): void
    {
        DB::transaction(function () use ($schedule, $data): void {
            if ($schedule->exists) {
                $schedule = $this->validateUpdate($schedule, $data);
            } else {
                $this->validateSchedule($data);
            }

            $schedule->fill($data)->save();
        }, 5);
    }

    /** @param array<string, mixed> $data */
    private function validateUpdate(DoctorSchedule $schedule, array $data): DoctorSchedule
    {
        $schedule = DoctorSchedule::lockForUpdate()->findOrFail($schedule->id);
        $future = Reservation::where('schedule_id', $schedule->id)->whereDate('reservation_date', '>=', today())->where('status', '!=', 'cancelled');
        $sessionChanged = (int) $data['doctor_id'] !== $schedule->doctor_id || (int) $data['day_of_week'] !== $schedule->day_of_week
            || $data['start_time'] !== substr($schedule->start_time, 0, 5) || $data['end_time'] !== substr($schedule->end_time, 0, 5);
        if ($sessionChanged && (clone $future)->exists()) {
            throw ValidationException::withMessages(['schedule' => 'Jadwal memiliki reservasi mendatang. Buat sesi baru untuk mengubah dokter/hari/jam.']);
        }
        $largestReservationCount = (clone $future)->select('reservation_date')->selectRaw('COUNT(*) as total')->groupBy('reservation_date')->get()->max('total') ?? 0;
        if ($data['max_quota'] < $largestReservationCount) {
            throw ValidationException::withMessages(['max_quota' => 'Kuota tidak boleh kurang dari jumlah reservasi yang sudah masuk.']);
        }
        if ($sessionChanged || ($data['is_active'] && ! $schedule->is_active)) {
            $this->validateSchedule($data, $schedule->id);
        }

        return $schedule;
    }

    /** @param array<string, mixed> $data */
    private function validateSchedule(array $data, ?int $id = null): void
    {
        Doctor::whereKey($data['doctor_id'])->lockForUpdate()->firstOrFail();
        $conflict = DoctorSchedule::where('doctor_id', $data['doctor_id'])->where('day_of_week', $data['day_of_week'])
            ->when($id, fn ($query) => $query->whereKeyNot($id))
            ->whereTime('start_time', '<', $data['end_time'].':00')->whereTime('end_time', '>', $data['start_time'].':00')
            ->orderBy('start_time')->first();
        if ($conflict) {
            $times = substr($conflict->start_time, 0, 5).'–'.substr($conflict->end_time, 0, 5).' WIB';
            throw ValidationException::withMessages(['start_time' => 'Jadwal bertabrakan dengan sesi dokter pukul '.$times.' pada hari yang sama.']);
        }
    }
}
