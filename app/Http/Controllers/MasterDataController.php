<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterDataRequest;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Polyclinic;
use App\Models\Reservation;
use App\Services\PracticeScheduleService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/MasterData', ['polyclinics' => Polyclinic::orderBy('name')->get(), 'doctors' => Doctor::with('polyclinic')->orderBy('name')->get()]);
    }

    public function schedules(Request $request): Response
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'day' => ['nullable', 'integer', 'between:0,6'],
        ]);
        $today = today();
        $date = isset($filters['date'])
            ? Carbon::parse($filters['date'])
            : $today->copy()->addDays(((int) ($filters['day'] ?? $today->dayOfWeek) - $today->dayOfWeek + 7) % 7);

        return Inertia::render('Admin/ScheduleManagement', [
            'schedules' => DoctorSchedule::with('doctor.polyclinic')->where('day_of_week', $date->dayOfWeek)->orderBy('start_time')->get(),
            'doctors' => Doctor::with('polyclinic')->orderBy('name')->get(),
            'today' => $today->toDateString(),
            'selectedDate' => $date->toDateString(),
            'selectedDay' => $date->dayOfWeek,
        ]);
    }

    public function store(MasterDataRequest $request, PracticeScheduleService $schedules, string $entity): RedirectResponse
    {
        $this->save($request, $schedules);

        return back()->with('success', 'Data berhasil ditambahkan.');
    }

    public function update(MasterDataRequest $request, PracticeScheduleService $schedules, string $entity, int $id): RedirectResponse
    {
        $this->save($request, $schedules);

        return back()->with('success', 'Perubahan berhasil disimpan.');
    }

    public function destroy(MasterDataRequest $request, string $entity, int $id): RedirectResponse
    {
        $model = $request->record();
        $stillUsed = match (true) {
            $model instanceof Polyclinic => $model->doctors()->exists(),
            $model instanceof Doctor => $model->schedules()->exists(),
            $model instanceof DoctorSchedule => $model->reservations()->exists(),
        };
        if ($stillUsed) {
            throw ValidationException::withMessages(['master' => 'Data masih digunakan. Nonaktifkan data untuk mempertahankan riwayat.']);
        }
        try {
            DB::transaction(fn () => $model->delete());
        } catch (QueryException $exception) {
            if (! str_starts_with((string) $exception->getCode(), '23')) {
                throw $exception;
            }
            throw ValidationException::withMessages(['master' => 'Data masih digunakan dan tidak dapat dihapus.']);
        }

        return back()->with('success', 'Data berhasil dihapus.');
    }

    private function save(MasterDataRequest $request, PracticeScheduleService $schedules): void
    {
        $record = $request->record();
        $input = $request->validated();
        if ($record instanceof DoctorSchedule) {
            $schedules->save($record, $input);
        } else {
            DB::transaction(function () use ($record, $input): void {
                if ($record instanceof Doctor && $record->exists && (int) $input['polyclinic_id'] !== $record->polyclinic_id
                    && Reservation::whereHas('schedule', fn ($query) => $query->where('doctor_id', $record->id))->exists()) {
                    throw ValidationException::withMessages(['polyclinic_id' => 'Dokter sudah memiliki riwayat reservasi. Tambahkan dokter baru untuk pindah poli.']);
                }

                $record->fill($input)->save();
            }, 5);
        }
    }
}
