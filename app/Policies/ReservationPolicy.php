<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): Response
    {
        return $user->role === 'admin' || $this->isPatientOwner($user, $reservation)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function cancel(User $user, Reservation $reservation): Response
    {
        return $this->isPatientOwner($user, $reservation)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function viewQr(User $user, Reservation $reservation): Response
    {
        return $this->isPatientOwner($user, $reservation) && $reservation->status === 'booked'
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function isPatientOwner(User $user, Reservation $reservation): bool
    {
        return $user->role === 'patient' && $reservation->patient_id === $user->patientProfile?->id;
    }
}
