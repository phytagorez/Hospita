<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $patient = $this->route('patient');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'no_rm' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('patient_profiles', 'no_rm')->ignore($patient)],
            'nik' => ['sometimes', 'required', 'digits:16', Rule::unique('patient_profiles', 'nik')->ignore($patient)],
            'birth_date' => ['sometimes', 'required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'gender' => ['sometimes', 'required', Rule::in(['male', 'female'])],
            'blood_type' => ['sometimes', 'nullable', Rule::in(['A', 'B', 'AB', 'O', 'unknown'])],
            'phone' => ['sometimes', 'required', 'regex:/^\\+?[0-9]{9,15}$/'],
            'address' => ['sometimes', 'required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama pasien', 'no_rm' => 'nomor rekam medis', 'nik' => 'NIK',
            'birth_date' => 'tanggal lahir', 'gender' => 'jenis kelamin', 'blood_type' => 'golongan darah',
            'phone' => 'nomor HP', 'address' => 'alamat',
        ];
    }
}
