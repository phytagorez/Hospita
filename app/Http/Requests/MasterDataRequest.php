<?php

namespace App\Http\Requests;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Polyclinic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;

class MasterDataRequest extends FormRequest
{
    private Polyclinic|Doctor|DoctorSchedule|null $record = null;

    public function record(): Polyclinic|Doctor|DoctorSchedule
    {
        if ($this->record !== null) {
            return $this->record;
        }

        $model = $this->newRecord($this->route('entity'));
        $id = $this->route('id');

        return $this->record = $id === null ? $model : $model->findOrFail($id);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('DELETE')) {
            return [];
        }

        $model = $this->record();

        return match ($this->route('entity')) {
            'polyclinics' => [
                'name' => ['required', 'string', 'max:100'],
                'code' => ['required', 'alpha_num', 'max:10', Rule::unique('polyclinics')->ignore($model)],
                'room_location' => ['required', 'string', 'max:100'],
                'base_admin_fee' => ['required', 'integer', 'min:0', 'max:10000000'],
                'is_active' => ['required', 'boolean'],
            ],
            'doctors' => [
                'name' => ['required', 'string', 'max:150'],
                'polyclinic_id' => ['required', 'integer', 'exists:polyclinics,id'],
                'sip_number' => ['required', 'string', 'max:100', Rule::unique('doctors')->ignore($model)],
                'photo' => ['nullable', 'url:https', 'max:255'],
                'is_active' => ['required', 'boolean'],
            ],
            'schedules' => [
                'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
                'day_of_week' => ['required', 'integer', 'between:0,6'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
                'max_quota' => ['required', 'integer', 'between:1,200'],
                'is_active' => ['required', 'boolean'],
                'closed_date' => [
                    'nullable', 'date_format:Y-m-d',
                    Rule::when(
                        fn (Fluent $input): bool => ! ($model instanceof DoctorSchedule
                            && $model->closed_date?->toDateString() === $input->get('closed_date')),
                        'after_or_equal:today',
                    ),
                ],
            ],
            default => abort(404),
        };
    }

    private function newRecord(string $entity): Polyclinic|Doctor|DoctorSchedule
    {
        return match ($entity) {
            'polyclinics' => new Polyclinic,
            'doctors' => new Doctor,
            'schedules' => new DoctorSchedule,
            default => abort(404),
        };
    }
}
