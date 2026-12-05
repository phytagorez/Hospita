<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $patient_id
 * @property int $schedule_id
 * @property string $booking_code
 * @property Carbon $reservation_date
 * @property string|null $appointment_time
 * @property int $queue_number
 * @property string $complaint
 * @property string $booking_type
 * @property string $status
 * @property int $admin_fee
 * @property Carbon|null $checked_in_at
 * @property CarbonInterface $updated_at
 * @property-read PatientProfile $patient
 * @property-read DoctorSchedule $schedule
 * @property-read Transaction|null $transaction
 */
#[Fillable(['booking_code', 'patient_id', 'schedule_id', 'reservation_date', 'appointment_time', 'queue_number', 'complaint', 'booking_type', 'status', 'admin_fee', 'checked_in_at'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reservation_date' => 'date:Y-m-d', 'checked_in_at' => 'datetime'];
    }

    public const PENDING = ['booked', 'waiting', 'examining', 'skipped'];

    /** @param Builder<Reservation> $query */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $now = now();
        $slotCutoff = $now->copy()->subMinutes(DoctorSchedule::APPOINTMENT_MINUTES);

        $query->whereIn('status', self::PENDING)
            ->whereDate('reservation_date', '>=', $now)
            ->where(function (Builder $query) use ($now, $slotCutoff): void {
                $query->where('status', '!=', 'booked')
                    ->orWhereDate('reservation_date', '>', $now)
                    ->orWhere(function (Builder $query) use ($now, $slotCutoff): void {
                        $query->whereNotNull('appointment_time')
                            ->when($slotCutoff->isSameDay($now), fn (Builder $query) => $query->whereTime('appointment_time', '>', $slotCutoff->toTimeString()));
                    })
                    ->orWhere(function (Builder $query) use ($now): void {
                        $query->whereNull('appointment_time')
                            ->whereHas('schedule', fn (Builder $query) => $query->whereTime('end_time', '>', $now->toTimeString()));
                    });
            });
    }

    /** @return Attribute<string, never> */
    protected function status(): Attribute
    {
        return Attribute::get(fn (string $status): string => $status === 'booked' && $this->checkInClosesAt()->lte(now()) ? 'no_show' : $status);
    }

    public function appointmentStartsAt(): Carbon
    {
        return Carbon::parse($this->reservation_date->toDateString().' '.($this->appointment_time ?? $this->schedule->start_time));
    }

    public function checkInClosesAt(): Carbon
    {
        return $this->appointment_time === null
            ? Carbon::parse($this->reservation_date->toDateString().' '.$this->schedule->end_time)
            : $this->appointmentStartsAt()->addMinutes(DoctorSchedule::APPOINTMENT_MINUTES);
    }

    public function estimatedTime(): ?string
    {
        if ($this->appointment_time !== null) {
            return null;
        }

        $start = $this->appointmentStartsAt();
        $duration = $start->diffInMinutes($this->checkInClosesAt());
        $patientsAhead = self::where('schedule_id', $this->schedule_id)
            ->whereDate('reservation_date', $this->reservation_date)
            ->where('queue_number', '<', $this->queue_number)
            ->where('status', '!=', 'cancelled')
            ->count();

        return $start->addMinutes((int) ($patientsAhead * $duration / $this->schedule->max_quota))->format('H:i');
    }

    public function examinationFinishesAt(): CarbonInterface
    {
        return $this->updated_at->copy()->addMinutes(DoctorSchedule::APPOINTMENT_MINUTES);
    }

    /** @return BelongsTo<PatientProfile, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class, 'patient_id');
    }

    /** @return BelongsTo<DoctorSchedule, $this> */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DoctorSchedule::class, 'schedule_id');
    }

    /** @return HasOne<Transaction, $this> */
    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }
}
