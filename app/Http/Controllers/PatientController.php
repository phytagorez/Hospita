<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientProfileRequest;
use App\Http\Requests\PatientRecordRequest;
use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function profile(Request $request): Response
    {
        return Inertia::render('Patient/Profile', ['profile' => $request->user()->patientProfile]);
    }

    public function update(PatientProfileRequest $request): RedirectResponse
    {
        $existingProfile = DB::transaction(function () use ($request): bool {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $profile = $user->patientProfile;
            if ($profile) {
                $profile->update($request->safe()->only(['phone', 'address']));

                return true;
            }
            PatientProfile::create([...$request->validated(), 'user_id' => $user->id]);

            return false;
        });

        $booking = $request->session()->pull('pending_booking', []);
        $destination = $booking === []
            ? redirect()->route($existingProfile ? 'patient.profile' : 'dashboard')
            : redirect()->route('reservations.create', $booking);

        return $destination->with('success', 'Profil pasien berhasil disimpan.');
    }

    public function index(Request $request): Response
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $data['search'] ?? '';
        $patients = PatientProfile::with('user')->withCount('reservations')
            ->when($search !== '', fn ($query) => $query->where(fn ($patients) => $patients
                ->where('no_rm', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($users) => $users->where('name', 'like', "%{$search}%"))))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return Inertia::render('Admin/Patients', ['patients' => $patients, 'search' => $search]);
    }

    public function show(PatientProfile $patient): Response
    {
        $reservations = $patient->reservations()->with(['schedule.doctor.polyclinic', 'transaction'])
            ->orderByDesc('reservation_date')->orderByDesc('id')->paginate(15);

        return Inertia::render('Admin/PatientDetail', ['patient' => $patient->load('user'), 'reservations' => $reservations]);
    }

    public function updateRecord(PatientRecordRequest $request, PatientProfile $patient): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($patient, $data): void {
            if (isset($data['name'])) {
                $patient->user->update(['name' => $data['name']]);
            }

            $patient->update(Arr::except($data, ['name']));
        });

        return back()->with('success', 'Data pasien berhasil diperbarui.');
    }
}
