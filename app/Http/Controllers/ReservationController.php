<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservationRequest;
use App\Models\DoctorSchedule;
use App\Models\Reservation;
use App\Services\BookingService;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $data = $request->validate([
            'date' => BookingService::dateRules(),
            'schedule' => ['nullable', 'integer', 'min:1'],
        ]);
        if (! $request->user()->patientProfile) {
            $request->session()->put('pending_booking', $data);

            return redirect()->route('patient.profile');
        }
        $activeReservation = $request->user()->patientProfile->reservations()->pending()->first();
        if ($activeReservation) {
            return redirect()->route('reservations.show', $activeReservation)
                ->with('error', BookingService::ACTIVE_RESERVATION_MESSAGE);
        }
        $date = $data['date'] ?? today()->toDateString();
        $sessions = DoctorSchedule::patientSessions($date)->get()
            ->map(fn (DoctorSchedule $schedule) => $schedule->availabilityOn($date));
        $schedules = $sessions->where('available', true)->values();
        $scheduleId = (int) ($data['schedule'] ?? 0);
        $requestedScheduleUnavailable = $scheduleId > 0 && ! $schedules->contains('id', $scheduleId);

        return Inertia::render('Patient/Booking', [
            'scheduleId' => $requestedScheduleUnavailable ? 0 : $scheduleId,
            'requestedScheduleUnavailable' => $requestedScheduleUnavailable,
            'date' => $date,
            'schedules' => $schedules,
            'sessionsEnded' => $sessions->isNotEmpty() && $sessions->every('unavailable_reason', 'Sesi sudah berakhir'),
            'today' => today()->toDateString(),
            'maxDate' => BookingService::lastBookableDate(),
        ]);
    }

    public function store(ReservationRequest $request, BookingService $booking): RedirectResponse
    {
        if (! $request->user()->patientProfile) {
            return redirect()->route('patient.profile');
        }
        $data = $request->validated();
        $reservation = $booking->book($request->user()->patientProfile, $data['schedule_id'], $data['reservation_date'], $data['complaint'], appointmentTime: $data['appointment_time'] ?? null);

        return redirect()->route('reservations.show', $reservation)->with('success', 'Reservasi berhasil. Tunjukkan tiket kepada petugas saat jam kunjungan.');
    }

    public function show(Request $request, Reservation $reservation): Response
    {
        Gate::authorize('view', $reservation);

        return $request->user()->role === 'admin'
            ? $this->adminRecord($reservation)
            : $this->patientTicket($reservation);
    }

    private function adminRecord(Reservation $reservation): Response
    {
        $reservation->load(['patient.user', 'schedule.doctor.polyclinic']);

        return Inertia::render('Admin/ReservationRecord', ['record' => [
            'id' => $reservation->id,
            'name' => $reservation->patient->user->name,
            'medicalNumber' => $reservation->patient->no_rm,
            'date' => $reservation->reservation_date->toDateString(),
            'doctor' => $reservation->schedule->doctor->name,
            'polyclinic' => $reservation->schedule->doctor->polyclinic->name,
            'startTime' => $reservation->schedule->start_time,
            'endTime' => $reservation->schedule->end_time,
            'bookingCode' => $reservation->booking_code,
            'appointmentTime' => $reservation->appointment_time,
            'queueNumber' => $reservation->queue_number,
            'status' => $reservation->status,
            'complaint' => $reservation->complaint,
        ]]);
    }

    private function patientTicket(Reservation $reservation): Response
    {
        $reservation->load(['patient.user', 'schedule.doctor.polyclinic', 'transaction']);

        return Inertia::render('Patient/Ticket', [
            'reservation' => $reservation,
            'estimate' => $reservation->estimatedTime(),
            'canCancel' => $reservation->status === 'booked' && $reservation->appointmentStartsAt()->gt(now()),
        ]);
    }

    public function destroy(Reservation $reservation, BookingService $booking): RedirectResponse
    {
        Gate::authorize('cancel', $reservation);
        $booking->cancel($reservation);

        return back()->with('success', 'Reservasi dibatalkan. Kuota telah dikembalikan.');
    }

    public function history(Request $request): Response
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $reservations = Reservation::with(['schedule.doctor.polyclinic', 'transaction'])
            ->where('patient_id', $request->user()->patientProfile?->id ?? 0)
            ->whereIn('status', ['completed', 'cancelled'])
            ->when($from, fn ($query) => $query->where('reservation_date', '>=', $from))
            ->when($to, fn ($query) => $query->where('reservation_date', '<=', $to))
            ->orderByDesc('reservation_date')->orderByDesc('id')
            ->paginate(12)->withQueryString();

        return Inertia::render('Patient/History', [
            'reservations' => $reservations,
            'filters' => ['from' => $from ?? '', 'to' => $to ?? ''],
        ]);
    }

    public function qr(Reservation $reservation, QrCode $qr): HttpResponse
    {
        Gate::authorize('viewQr', $reservation);

        return response($qr->svg($reservation->booking_code), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store']);
    }
}
