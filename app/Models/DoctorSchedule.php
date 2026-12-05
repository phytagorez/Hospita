<?php

namespace App\Models;

use Database\Factories\DoctorScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $doctor_id
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property int $max_quota
 * @property bool $is_active
 * @property Carbon|null $closed_date
 * @property int $booked_count
 * @property-read Doctor $doctor
 * @property-read Collection<int, Reservation> $reservations
 */
#[Fillable(['doctor_id', 'day_of_week', 'start_time', 'end_time', 'max_quota', 'is_active', 'closed_date'])]
class DoctorSchedule extends Model
{
    public const APPOINTMENT_MINUTES = 30;

    /** @use HasFactory<DoctorScheduleFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'closed_date' => 'date:Y-m-d', 'day_of_week' => 'integer', 'max_quota' => 'integer'];
    }

    /** @param Builder<DoctorSchedule> $query */
    #[Scope]
    protected function withActiveProviders(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereHas('doctor', fn (Builder $doctor) => $doctor->where('is_active', true)
                ->whereHas('polyclinic', fn (Builder $polyclinic) => $polyclinic->where('is_active', true)));
    }

    public function hasActiveProviders(): bool
    {
        return $this->is_active && $this->doctor->is_active && $this->doctor->polyclinic->is_active;
    }

    /** @param Builder<DoctorSchedule> $query */
    #[Scope]
    protected function patientSessions(Builder $query, string $date): void
    {
        $query->with(['doctor.polyclinic', 'reservations' => fn ($reservations) => $reservations
            ->select(['id', 'schedule_id', 'appointment_time'])
            ->whereDate('reservation_date', $date)->whereNotNull('appointment_time')->where('status', '!=', 'cancelled')])
            ->where('day_of_week', Carbon::parse($date)->dayOfWeek)
            ->withActiveProviders()
            ->withCount(['reservations as booked_count' => fn ($reservations) => $reservations
                ->whereDate('reservation_date', $date)->where('status', '!=', 'cancelled')])
            ->orderBy('start_time')->orderBy('id');
    }

    public function availabilityOn(string $date): self
    {
        $remaining = max(0, $this->max_quota - $this->booked_count);
        $slots = $this->appointmentSlotsOn($date);
        $occupied = $this->reservations->map(fn (Reservation $reservation): string => substr((string) $reservation->appointment_time, 0, 5))->all();
        $freeSlots = array_values(array_diff($slots, $occupied));
        $this->unsetRelation('reservations');
        $reason = match (true) {
            $this->closed_date?->toDateString() === $date => 'Jadwal ditutup',
            $slots === [] && Carbon::parse($date.' '.$this->start_time)->lte(now()) => 'Sesi sudah berakhir',
            $slots === [] => 'Tidak ada slot 30 menit',
            $remaining === 0 || $freeSlots === [] => 'Kuota penuh',
            default => null,
        };

        return $this->setAttribute('remaining', $reason === null ? min($remaining, count($freeSlots)) : 0)
            ->setAttribute('available_slots', $reason === null ? $freeSlots : [])
            ->setAttribute('available', $reason === null)
            ->setAttribute('unavailable_reason', $reason);
    }

    /** @return list<string> */
    public function appointmentSlotsOn(string $date): array
    {
        $start = Carbon::parse($date.' '.$this->start_time);
        $end = Carbon::parse($date.' '.$this->end_time);
        $slot = $start->copy()->startOfHour()->addMinutes(intdiv($start->minute, self::APPOINTMENT_MINUTES) * self::APPOINTMENT_MINUTES);
        if ($slot->lt($start)) {
            $slot->addMinutes(self::APPOINTMENT_MINUTES);
        }

        $times = [];
        $now = now();
        for (; $slot->copy()->addMinutes(self::APPOINTMENT_MINUTES)->lte($end); $slot->addMinutes(self::APPOINTMENT_MINUTES)) {
            if ($slot->gt($now)) {
                $times[] = $slot->format('H:i');
            }
        }

        return $times;
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'schedule_id');
    }
}
