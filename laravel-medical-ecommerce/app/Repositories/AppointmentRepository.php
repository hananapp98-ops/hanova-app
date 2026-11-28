<?php

namespace App\Repositories;

use App\Models\Appointment;
use App\Models\User;

class AppointmentRepository
{
    public function getUserAppointments($userId, $perPage = 15)
    {
        $user = User::findOrFail($userId);
        $query = Appointment::query();

        if ($user->hasAnyRole(['admin', 'staff'])) {
            // Dashboard staff can supervise the full schedule.
        } elseif ($user->hasRole('doctor')) {
            $query->where('doctor_id', $user->id);
        } else {
            $query->whereHas('patient', function ($patient) use ($userId) {
                $patient->where('user_id', $userId);
            });
        }

        return $query
        ->with(['patient', 'doctor', 'consultation.conversation'])
        ->latest()->paginate($perPage);
    }

    public function getAllAppointments($perPage = 15)
    {
        return Appointment::with(['patient', 'doctor', 'consultation.conversation'])->latest()->paginate($perPage);
    }

    public function findById($id)
    {
        return Appointment::with(['patient', 'doctor', 'consultation.conversation'])->findOrFail($id);
    }

    public function create(array $data)
    {
        return Appointment::create($data);
    }

    public function update(Appointment $appointment, array $data)
    {
        $appointment->update($data);
        return $appointment;
    }

    public function delete(Appointment $appointment)
    {
        return $appointment->delete();
    }
}
