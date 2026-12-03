<?php

namespace App\Services;

use App\Models\DoctorSchedule;
use App\Models\PatientProfile;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * menangani pendaftaran walk-in dan perubahan status pada halaman meja antrean.
 * aturan tanggal, jam, dan transisi status diperiksa sebelum model reservation diperbarui.
 */
class QueueService
{
    public function __construct(private BookingService $booking) {}

    /** @param array<string, mixed> $data */
    public function registerWalkIn(array $data): void
    {
        DB::transaction(function () use ($data) {
            if (! empty($data['patient_identifier'])) {
                $patient = PatientProfile::where('no_rm', $data['patient_identifier'])->orWhere('nik', $data['patient_identifier'])->first();
                if (! $patient) {
                    throw ValidationException::withMessages(['patient_identifier' => 'No. RM atau NIK tidak ditemukan.']);
                }
            } else {
                $user = User::create(['name' => $data['name'], 'email' => Str::uuid().'@walkin.invalid', 'password' => Str::random(64), 'role' => 'patient']);
                $patient = PatientProfile::create([
                    'user_id' => $user->id, 'no_rm' => 'RM-'.Str::upper((string) Str::ulid()),
                    ...array_intersect_key($data, array_flip(['nik', 'birth_date', 'gender', 'phone', 'address'])),
                ]);
            }
            $this->booking->book($patient, $data['schedule_id'], today()->toDateString(), $data['complaint'], 'walk_in');
        }, 5);
    }

    public function changeStatus(Reservation $reservation, string $status): void
    {
        DB::transaction(function () use ($reservation, $status) {
            DoctorSchedule::whereKey($reservation->schedule_id)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::lockForUpdate()->findOrFail($reservation->id);
            $allowed = ['booked' => ['waiting'], 'waiting' => ['examining', 'skipped'], 'examining' => ['completed'], 'skipped' => ['waiting']];
            if (! $reservation->reservation_date->isToday() || ! in_array($status, $allowed[$reservation->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status tidak valid atau kunjungan bukan hari ini.']);
            }
            if (($reservation->status === 'booked' || $status === 'completed') && ($block = $this->actionBlock($reservation)) !== null) {
                throw ValidationException::withMessages(['status' => $block]);
            }
            if ($status === 'examining' && $reservation->booking_type === 'online' && $reservation->appointmentStartsAt()->isFuture()) {
                throw ValidationException::withMessages(['status' => 'Pemeriksaan dapat dimulai pada jam janji pasien.']);
            }
            if ($status === 'examining' && Reservation::where('schedule_id', $reservation->schedule_id)->whereDate('reservation_date', today())->where('status', 'examining')->exists()) {
                throw ValidationException::withMessages(['status' => 'Selesaikan pasien yang sedang diperiksa pada sesi ini terlebih dahulu.']);
            }
            $reservation->update(['status' => $status, ...($reservation->status === 'booked' ? ['checked_in_at' => now()] : [])]);
        }, 5);
    }

    public function actionBlock(Reservation $reservation): ?string
    {
        if ($reservation->status === 'booked') {
            $start = $reservation->appointmentStartsAt();
            $end = $reservation->checkInClosesAt();

            return match (true) {
                $start->isFuture() => 'Check-in dibuka pukul '.$start->format('H:i').' WIB.',
                ! $end->isFuture() => 'Waktu check-in berakhir pukul '.$end->format('H:i').' WIB.',
                default => null,
            };
        }

        if ($reservation->status === 'examining' && ($finish = $reservation->examinationFinishesAt())->isFuture()) {
            return 'Pemeriksaan dapat diselesaikan mulai pukul '.$finish->format('H:i').' WIB.';
        }

        return null;
    }
}
