<?php

namespace App\Http\Requests;

use App\Services\BookingService;
use Illuminate\Foundation\Http\FormRequest;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'patient';
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:doctor_schedules,id'],
            'reservation_date' => BookingService::dateRules(required: true),
            'appointment_time' => ['nullable', 'date_format:H:i'],
            'complaint' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }
}
