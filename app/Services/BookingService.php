<?php

namespace App\Services;

use App\Models\DoctorSchedule;
use App\Models\PatientProfile;
use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const ADVANCE_BOOKING_DAYS = 7;

    public const ACTIVE_RESERVATION_MESSAGE = 'Anda masih memiliki satu janji aktif. Selesaikan atau batalkan janji tersebut sebelum membuat janji baru.';

    public static function lastBookableDate(): string
    {
        return today()->addDays(self::ADVANCE_BOOKING_DAYS)->toDateString();
    }

    /** @return list<string> */
    public static function dateRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'date_format:Y-m-d',
            'after_or_equal:today',
            'before_or_equal:'.self::lastBookableDate(),
        ];
    }

    public function book(PatientProfile $patient, int $scheduleId, string $date, string $complaint, string $type = 'online', ?string $appointmentTime = null): Reservation
    {
        return DB::transaction(function () use ($patient, $scheduleId, $date, $complaint, $type, $appointmentTime) {
            PatientProfile::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $schedule = DoctorSchedule::with('doctor.polyclinic')->lockForUpdate()->findOrFail($scheduleId);
            $visit = Carbon::parse($date);
            $start = Carbon::parse($date.' '.$schedule->start_time);
            $end = Carbon::parse($date.' '.$schedule->end_time);
            $wrongDay = $schedule->closed_date?->toDateString() === $date || $visit->dayOfWeek !== $schedule->day_of_week;
            $outsideBookingWindow = $visit->lt(today()) || $visit->toDateString() > self::lastBookableDate();
            $sessionEnded = ($type === 'online' && $appointmentTime === null ? $start : $end)->lte(now());

            if (! $schedule->hasActiveProviders() || $wrongDay || $outsideBookingWindow || $sessionEnded) {
                throw ValidationException::withMessages(['schedule_id' => 'Jadwal tidak tersedia atau sesi telah ditutup.']);
            }
            if ($patient->reservations()->pending()->exists()) {
                throw ValidationException::withMessages(['schedule_id' => self::ACTIVE_RESERVATION_MESSAGE]);
            }
            $session = Reservation::where('schedule_id', $scheduleId)->whereDate('reservation_date', $date);
            if ((clone $session)->where('status', '!=', 'cancelled')->count() >= $schedule->max_quota) {
                throw ValidationException::withMessages(['schedule_id' => 'Kuota sesi sudah penuh. Silakan pilih jadwal lain.']);
            }

            if ($appointmentTime !== null && (! in_array($appointmentTime, $schedule->appointmentSlotsOn($date), true)
                || (clone $session)->where('status', '!=', 'cancelled')->whereTime('appointment_time', $appointmentTime.':00')->exists())) {
                throw ValidationException::withMessages(['appointment_time' => 'Jam ini sudah tidak tersedia. Silakan pilih jam lain.']);
            }

            return Reservation::create([
                'patient_id' => $patient->id, 'schedule_id' => $scheduleId,
                'booking_code' => 'KS'.Str::upper(Str::random(12)),
                'reservation_date' => $date, 'appointment_time' => $appointmentTime, 'queue_number' => ((clone $session)->max('queue_number') ?? 0) + 1,
                'complaint' => $complaint, 'booking_type' => $type,
                'status' => $type === 'walk_in' ? 'waiting' : 'booked',
                'checked_in_at' => $type === 'walk_in' ? now() : null,
                'admin_fee' => $schedule->doctor->polyclinic->base_admin_fee,
            ]);
        }, 5);
    }

    public function cancel(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            DoctorSchedule::whereKey($reservation->schedule_id)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::with('schedule')->lockForUpdate()->findOrFail($reservation->id);
            if ($reservation->status !== 'booked' || $reservation->appointmentStartsAt()->lte(now())) {
                throw ValidationException::withMessages(['reservation' => 'Reservasi hanya dapat dibatalkan sebelum waktu kunjungan dan sebelum check-in.']);
            }
            $reservation->update(['status' => 'cancelled']);
        }, 5);
    }
}
