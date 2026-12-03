<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class WalkInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** @return array<string, list<string|In>> */
    public function rules(): array
    {
        return [
            'patient_identifier' => ['nullable', 'string', 'max:50'],
            'name' => ['required_without:patient_identifier', 'nullable', 'string', 'max:150'],
            'nik' => ['required_without:patient_identifier', 'nullable', 'digits:16', 'unique:patient_profiles,nik'],
            'birth_date' => ['required_without:patient_identifier', 'nullable', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'gender' => ['required_without:patient_identifier', 'nullable', Rule::in(['male', 'female'])],
            'phone' => ['required_without:patient_identifier', 'nullable', 'regex:/^\\+?[0-9]{9,15}$/'],
            'address' => ['required_without:patient_identifier', 'nullable', 'string', 'min:5', 'max:1000'],
            'schedule_id' => ['required', 'integer', 'exists:doctor_schedules,id'],
            'complaint' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }
}
