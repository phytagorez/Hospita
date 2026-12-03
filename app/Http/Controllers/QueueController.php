<?php

namespace App\Http\Controllers;

use App\Http\Requests\WalkInRequest;
use App\Models\DoctorSchedule;
use App\Models\Reservation;
use App\Services\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * menyiapkan admin/queue dan menerima permintaan check-in, perubahan status, serta pendaftaran walk-in.
 * daftar dibaca dari reservasi dan jadwal. queueservice menangani perubahan dan aturan antrean.
 */
class QueueController extends Controller
{
    public function __construct(private QueueService $queue) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Queue', [
            'reservations' => Reservation::with(['patient.user', 'schedule.doctor.polyclinic'])
                ->whereDate('reservation_date', today())
                ->orderBy('schedule_id')->orderBy('queue_number')->get()
                ->each(fn (Reservation $reservation) => $reservation->setAttribute('action_block', $this->queue->actionBlock($reservation))),
            'schedules' => DoctorSchedule::with('doctor.polyclinic')->where('day_of_week', today()->dayOfWeek)->orderBy('start_time')->get(),
            'today' => today()->toDateString(),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate(['booking_code' => ['required', 'string', 'max:16']]);
        $reservation = Reservation::where('booking_code', Str::upper(trim($data['booking_code'])))->first();
        if (! $reservation) {
            throw ValidationException::withMessages(['booking_code' => 'Kode booking tidak ditemukan.']);
        }

        $this->queue->changeStatus($reservation, 'waiting');

        return back()->with('success', 'Status antrean berhasil diperbarui.');
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['waiting', 'examining', 'completed', 'skipped'])]]);

        $this->queue->changeStatus($reservation, $data['status']);

        return back()->with('success', 'Status antrean berhasil diperbarui.');
    }

    public function walkIn(WalkInRequest $request): RedirectResponse
    {
        $this->queue->registerWalkIn($request->validated());

        return back()->with('success', 'Pasien walk-in berhasil masuk antrean.');
    }
}
