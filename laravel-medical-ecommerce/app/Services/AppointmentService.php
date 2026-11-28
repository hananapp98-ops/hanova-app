<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Notification;
use App\Models\User;
use App\Repositories\AppointmentRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AppointmentService
{
    private const WEEKLY_HOLIDAY_DAY_KEYS = ['friday'];

    private const DEFAULT_SLOTS = [
        'clinic' => [
            'default' => [
                ['start' => '09:00', 'end' => '12:00'],
                ['start' => '14:00', 'end' => '17:00'],
            ],
        ],
        'online' => [
            'default' => [
                ['start' => '10:00', 'end' => '13:00'],
                ['start' => '15:00', 'end' => '18:00'],
            ],
        ],
        'duration_minutes' => [
            'consultation' => 15,
            'session' => 60,
            'treatment' => 30,
        ],
    ];

    protected AppointmentRepository $appointmentRepository;

    public function __construct(
        AppointmentRepository $appointmentRepository,
        private readonly ChatService $chatService,
    )
    {
        $this->appointmentRepository = $appointmentRepository;
    }

    public function getUserAppointments($userId)
    {
        return $this->appointmentRepository->getUserAppointments($userId);
    }

    public function getAllAppointments()
    {
        return $this->appointmentRepository->getAllAppointments();
    }

    public function getAppointmentById($id)
    {
        return $this->appointmentRepository->findById($id);
    }

    public function bookAppointment(array $data)
    {
        return DB::transaction(fn () => $this->bookAppointmentLocked($data), 3);
    }

    private function bookAppointmentLocked(array $data)
    {
        $data['status'] = 'pending';
        $data['provider_type'] = in_array($data['provider_type'] ?? null, ['doctor', 'team'], true)
            ? $data['provider_type']
            : 'doctor';
        $data['appointment_type'] = $this->normalizeAppointmentType($data['appointment_type'] ?? null);
        $data['specialty'] = $this->normalizeSpecialty($data['specialty'] ?? null);

        if ($data['specialty'] === 'nutrition') {
            if (($data['type'] ?? null) !== 'online') {
                throw ValidationException::withMessages([
                    'type' => 'Nutrition consultations are available online only.',
                ]);
            }
            if ($data['appointment_type'] !== 'consultation') {
                throw ValidationException::withMessages([
                    'appointment_type' => 'Nutrition appointments must be booked as consultations.',
                ]);
            }
        }

        $doctor = $this->resolveDoctor($data['doctor_id'] ?? null);
        User::query()->whereKey($doctor->id)->lockForUpdate()->firstOrFail();
        $schedule = $this->resolveSchedule($doctor);
        $durationMinutes = $this->resolveDurationMinutes($schedule, $data['appointment_type']);
        $appointmentDate = !empty($data['date'])
            ? Carbon::parse((string) $data['date'])->startOfDay()
            : null;

        if ($appointmentDate && $this->isWeeklyHoliday($appointmentDate)) {
            throw ValidationException::withMessages([
                'date' => $this->weeklyHolidayMessage('ar'),
            ]);
        }

        if (! empty($data['patient_id'])
            && ! empty($data['date'])
            && ! empty($data['time'])
            && $this->patientHasOverlappingAppointment(
                (int) $data['patient_id'],
                (string) $data['date'],
                (string) $data['time'],
                $durationMinutes,
            )) {
            throw ValidationException::withMessages([
                'time' => 'You already have another appointment during this time.',
            ]);
        }

        if (($data['type'] ?? 'clinic') === 'clinic'
            && ! empty($data['patient_id'])
            && $this->patientHasFutureClinicAppointment((int) $data['patient_id'])) {
            throw ValidationException::withMessages([
                'type' => 'You already have an active clinic appointment. You may still book an online appointment.',
            ]);
        }

        if (
            empty($data['date'])
            || empty($data['time'])
            || !$this->isTimeAvailable(
                $doctor,
                (string) $data['date'],
                (string) $data['time'],
                (string) ($data['type'] ?? 'clinic'),
                $durationMinutes
            )
        ) {
            throw ValidationException::withMessages([
                'time' => 'Selected time is no longer available.',
            ]);
        }

        if (Schema::hasColumn('appointments', 'doctor_id')) {
            $data['doctor_id'] = $doctor->id;
        } else {
            unset($data['doctor_id']);
        }

        if (Schema::hasColumn('appointments', 'duration_minutes')) {
            $data['duration_minutes'] = $durationMinutes;
        } else {
            unset($data['duration_minutes']);
        }

        if (!Schema::hasColumn('appointments', 'appointment_type')) {
            unset($data['appointment_type']);
        }

        $appointment = $this->appointmentRepository->create($data);

        if (($data['appointment_type'] ?? null) === 'consultation') {
            $appointment->loadMissing('patient');
            $consultation = Consultation::firstOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'user_id' => $appointment->patient->user_id,
                    'patient_id' => $appointment->patient_id,
                    'doctor_id' => $appointment->doctor_id,
                    'type' => 'pre_booked',
                    'status' => 'pending',
                    'notes' => $appointment->type === 'online'
                        ? 'Online consultation booked from the mobile application.'
                        : 'Clinic consultation booked from the mobile application.',
                ]
            );
            $this->chatService->startConversation(
                $consultation->user_id,
                $consultation->doctor_id,
                $consultation->id,
                $appointment->provider_type,
            );
        }

        $appointment->loadMissing('patient');
        $staffIds = User::role('admin')->pluck('id')
            ->push($appointment->doctor_id)
            ->filter()->unique();
        foreach ($staffIds as $staffId) {
            Notification::create([
                'user_id' => $staffId,
                'title' => 'موعد جديد',
                'body' => 'تم حجز موعد جديد بواسطة '.($appointment->patient?->name ?? 'مراجعة').' بتاريخ '.$appointment->date.' '.$appointment->time.'.',
                'type' => 'new_appointment',
                'data' => ['appointment_id' => $appointment->id],
            ]);
        }

        return $appointment->load('consultation');
    }

    public function getAvailableSlots(array $filters): array
    {
        $dateString = $filters['date'] ?? null;
        if (!$dateString) {
            throw new RuntimeException('Date is required.');
        }

        $sessionType = strtolower($filters['type'] ?? 'clinic');
        if (!in_array($sessionType, ['clinic', 'online'], true)) {
            $sessionType = 'clinic';
        }

        $appointmentType = $this->normalizeAppointmentType($filters['appointment_type'] ?? null);
        $lang = str_starts_with((string) ($filters['lang'] ?? 'ar'), 'en') ? 'en' : 'ar';
        $date = Carbon::parse($dateString)->startOfDay();
        $doctor = $this->resolveDoctor($filters['doctor_id'] ?? null);
        $schedule = $this->resolveSchedule($doctor);
        $durationMinutes = $this->resolveDurationMinutes($schedule, $appointmentType);

        if ($this->isWeeklyHoliday($date)) {
            return $this->closedSlotsResponse(
                doctor: $doctor,
                date: $date,
                sessionType: $sessionType,
                appointmentType: $appointmentType,
                durationMinutes: $durationMinutes,
                reason: 'weekly_holiday',
                message: $this->weeklyHolidayMessage($lang),
            );
        }

        $windows = $this->resolveWindows($schedule, $sessionType, $date);
        $bookedAppointments = $this->getBookedAppointments(
            $date->toDateString(),
            $doctor->id,
            $sessionType,
        );

        return [
            'doctor_id' => $doctor->id,
            'doctor_name' => $doctor->name,
            'date' => $date->toDateString(),
            'type' => $sessionType,
            'appointment_type' => $appointmentType,
            'duration_minutes' => $durationMinutes,
            'is_closed' => false,
            'unavailable_reason' => null,
            'message' => null,
            'slots' => $this->generateSlots($date, $windows, $durationMinutes, $bookedAppointments),
        ];
    }

    public function updateAppointment($id, array $data)
    {
        return DB::transaction(fn () => $this->updateAppointmentLocked($id, $data), 3);
    }

    private function updateAppointmentLocked($id, array $data)
    {
        $appointment = Appointment::query()->lockForUpdate()->findOrFail($id);

        if (isset($data['status']) && $data['status'] !== $appointment->status
            && ! $this->canTransitionAppointment($appointment->status, $data['status'])) {
            throw ValidationException::withMessages([
                'status' => __('appointments.invalid_status_transition'),
            ]);
        }

        $isRescheduling = isset($data['date']) || isset($data['time']) || isset($data['type']) || isset($data['appointment_type']) || isset($data['specialty']);
        if ($isRescheduling) {
            $date = (string) ($data['date'] ?? $appointment->date);
            $time = (string) ($data['time'] ?? substr((string) $appointment->time, 0, 5));
            $sessionType = (string) ($data['type'] ?? $appointment->type);
            $appointmentType = $this->normalizeAppointmentType($data['appointment_type'] ?? $appointment->appointment_type);
            $specialty = $this->normalizeSpecialty($data['specialty'] ?? $appointment->specialty);
            $sessionType = strtolower((string) ($data['type'] ?? $appointment->type));
            if ($specialty === 'nutrition' && ($sessionType !== 'online' || $appointmentType !== 'consultation')) {
                throw ValidationException::withMessages([
                    'specialty' => 'Nutrition is available as an online consultation only.',
                ]);
            }
            $doctor = $this->resolveDoctor($data['doctor_id'] ?? $appointment->doctor_id);
            User::query()->whereKey($doctor->id)->lockForUpdate()->firstOrFail();
            $schedule = $this->resolveSchedule($doctor);
            $duration = $this->resolveDurationMinutes($schedule, $appointmentType);

            if ($sessionType === 'clinic'
                && $this->patientHasFutureClinicAppointment((int) $appointment->patient_id, (int) $appointment->id)) {
                throw ValidationException::withMessages([
                    'type' => 'The patient already has another active clinic appointment.',
                ]);
            }

            if ($this->patientHasOverlappingAppointment(
                (int) $appointment->patient_id,
                $date,
                $time,
                $duration,
                (int) $appointment->id,
            )) {
                throw ValidationException::withMessages([
                    'time' => 'The patient already has another appointment during this time.',
                ]);
            }

            if (! $this->isTimeAvailable($doctor, $date, $time, $sessionType, $duration, $appointment->id)) {
                throw ValidationException::withMessages(['time' => 'Selected time is no longer available.']);
            }

            $data['doctor_id'] = $doctor->id;
            $data['appointment_type'] = $appointmentType;
            $data['specialty'] = $specialty;
            $data['duration_minutes'] = $duration;
            $data['status'] = 'pending';
        }

        $updated = $this->appointmentRepository->update($appointment, $data);
        $updated->loadMissing('consultation.conversation');
        if ($updated->consultation) {
            $updated->consultation->update(['doctor_id' => $updated->doctor_id]);
            $updated->consultation->conversation?->update([
                'doctor_id' => $updated->doctor_id,
                'care_scope' => $updated->provider_type === 'team' ? 'team' : 'doctor',
            ]);
        }
        if (array_key_exists('status', $data) || $isRescheduling) {
            $updated->loadMissing('patient');
            $staffIds = User::role('admin')->pluck('id')->push($updated->doctor_id)->filter()->unique();
            foreach ($staffIds as $staffId) {
                Notification::create([
                    'user_id' => $staffId,
                    'title' => $isRescheduling ? 'تم تعديل موعد' : 'تحديث موعد',
                    'body' => 'موعد '.($updated->patient?->name ?? 'المراجعة').' بتاريخ '.$updated->date.' '.$updated->time.' أصبح '.$updated->status.'.',
                    'type' => 'appointment_updated',
                    'data' => ['appointment_id' => $updated->id, 'status' => $updated->status],
                ]);
            }
        }

        return $updated;
    }

    public function cancelAppointment($id, ?string $reason = null)
    {
        $appointment = $this->appointmentRepository->findById($id);

        if ($appointment->status === 'completed') {
            throw ValidationException::withMessages([
                'status' => 'A completed appointment cannot be cancelled.',
            ]);
        }

        return $this->appointmentRepository->update($appointment, [
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
        ]);
    }

    private function patientHasOverlappingAppointment(
        int $patientId,
        string $date,
        string $time,
        int $durationMinutes,
        ?int $ignoreAppointmentId = null,
    ): bool
    {
        $requestedStart = Carbon::parse(sprintf('%s %s', $date, $time));
        $requestedEnd = $requestedStart->copy()->addMinutes($durationMinutes);
        $query = Appointment::query()
            ->where('patient_id', $patientId)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('date', Carbon::parse($date)->toDateString());

        if ($ignoreAppointmentId) {
            $query->whereKeyNot($ignoreAppointmentId);
        }

        return $query->get()->contains(function (Appointment $appointment) use ($requestedStart, $requestedEnd) {
            if (! $appointment->date || ! $appointment->time) {
                return false;
            }

            $appointmentStart = Carbon::parse(sprintf('%s %s', $appointment->date, $appointment->time));
            $appointmentEnd = $appointmentStart->copy()->addMinutes(
                $this->durationForAppointment($appointment, 30)
            );

            return $requestedStart->lt($appointmentEnd) && $requestedEnd->gt($appointmentStart);
        });
    }

    private function patientHasFutureClinicAppointment(int $patientId, ?int $ignoreAppointmentId = null): bool
    {
        $query = Appointment::query()
            ->where('patient_id', $patientId)
            ->where('type', 'clinic')
            ->whereIn('status', ['pending', 'confirmed']);

        if ($ignoreAppointmentId) {
            $query->whereKeyNot($ignoreAppointmentId);
        }

        return $query->get()->contains(function (Appointment $appointment) {
            if (! $appointment->date || ! $appointment->time) return false;
            $start = Carbon::parse(sprintf('%s %s', $appointment->date, $appointment->time));
            return $start->copy()->addMinutes($this->durationForAppointment($appointment, 30))->isFuture();
        });
    }

    private function resolveDoctor(?int $doctorId = null): User
    {
        if ($doctorId) {
            $doctor = User::find($doctorId);
            if ($doctor) {
                return $doctor;
            }
        }

        $doctorWithSchedule = Schema::hasColumn('users', 'availability_schedule')
            ? User::query()->whereNotNull('availability_schedule')->latest()->first()
            : null;

        if ($doctorWithSchedule) {
            return $doctorWithSchedule;
        }

        return User::role('doctor')->latest()->first()
            ?? User::role('admin')->latest()->first()
            ?? User::latest()->first()
            ?? throw new RuntimeException('No doctor account is available.');
    }

    private function isTimeAvailable(
        User $doctor,
        string $dateString,
        string $timeString,
        string $sessionType,
        int $durationMinutes,
        ?int $ignoreAppointmentId = null
    ): bool {
        $date = Carbon::parse($dateString)->startOfDay();
        if ($this->isWeeklyHoliday($date)) {
            return false;
        }

        $schedule = $this->resolveSchedule($doctor);
        $windows = $this->resolveWindows($schedule, $sessionType, $date);

        if (empty($windows)) {
            return false;
        }

        $requestedStart = Carbon::parse(sprintf('%s %s', $date->toDateString(), $timeString));
        $requestedEnd = $requestedStart->copy()->addMinutes($durationMinutes);

        if ($requestedStart->lte(now())) {
            return false;
        }

        $bookedAppointments = $this->getBookedAppointments(
            $date->toDateString(),
            $doctor->id,
            $sessionType,
        );
        if ($ignoreAppointmentId) {
            $bookedAppointments = $bookedAppointments->where('id', '!=', $ignoreAppointmentId);
        }

        foreach ($windows as $window) {
            $windowStart = Carbon::parse(sprintf('%s %s', $date->toDateString(), $window['start']));
            $windowEnd = Carbon::parse(sprintf('%s %s', $date->toDateString(), $window['end']));

            if ($requestedStart->gte($windowStart) && $requestedEnd->lte($windowEnd)) {
                return !$this->isSlotBooked($requestedStart, $requestedEnd, $bookedAppointments, $durationMinutes);
            }
        }

        return false;
    }

    private function resolveSchedule(User $doctor): array
    {
        $schedule = is_array($doctor->availability_schedule ?? null)
            ? $doctor->availability_schedule
            : [];

        return $schedule ?: self::DEFAULT_SLOTS;
    }

    private function resolveWindows(array $schedule, string $sessionType, Carbon $date): array
    {
        $dayKey = strtolower($date->format('l'));

        $daySpecificWindows = data_get($schedule, "{$sessionType}.{$dayKey}");
        if (is_array($daySpecificWindows)) {
            return $this->normalizeWindows($daySpecificWindows);
        }

        $candidates = [
            data_get($schedule, "{$sessionType}.default"),
            data_get($schedule, 'default'),
            data_get(self::DEFAULT_SLOTS, "{$sessionType}.{$dayKey}"),
            data_get(self::DEFAULT_SLOTS, "{$sessionType}.default"),
            data_get(self::DEFAULT_SLOTS, 'default'),
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate) && !empty($candidate)) {
                return $this->normalizeWindows($candidate);
            }
        }

        return [];
    }

    private function normalizeWindows(array $windows): array
    {
        return array_values(array_filter($windows, static function ($window) {
            return is_array($window)
                && isset($window['start'], $window['end'])
                && $window['start'] !== ''
                && $window['end'] !== '';
        }));
    }

    private function isWeeklyHoliday(Carbon $date): bool
    {
        return in_array(strtolower($date->format('l')), self::WEEKLY_HOLIDAY_DAY_KEYS, true);
    }

    private function weeklyHolidayMessage(string $lang): string
    {
        return $lang === 'en'
            ? 'Friday is a clinic holiday, so there are no appointments available. Please choose another day.'
            : 'يوم الجمعة عطلة في العيادة، لا توجد مواعيد متاحة. اختاري يوماً آخر.';
    }

    private function closedSlotsResponse(
        User $doctor,
        Carbon $date,
        string $sessionType,
        string $appointmentType,
        int $durationMinutes,
        string $reason,
        string $message
    ): array {
        return [
            'doctor_id' => $doctor->id,
            'doctor_name' => $doctor->name,
            'date' => $date->toDateString(),
            'type' => $sessionType,
            'appointment_type' => $appointmentType,
            'duration_minutes' => $durationMinutes,
            'is_closed' => true,
            'unavailable_reason' => $reason,
            'message' => $message,
            'slots' => [],
        ];
    }

    private function getBookedAppointments(string $date, int $doctorId, string $sessionType): Collection
    {
        $query = Appointment::query()
            ->whereDate('date', $date)
            ->where('type', $sessionType)
            ->whereNotIn('status', ['cancelled', 'completed']);

        if (Schema::hasColumn('appointments', 'doctor_id')) {
            $query->where(function ($builder) use ($doctorId) {
                $builder->where('doctor_id', $doctorId)
                    ->orWhereNull('doctor_id');
            });
        }

        return $query->get();
    }

    private function generateSlots(Carbon $date, array $windows, int $durationMinutes, Collection $bookedAppointments): array
    {
        $slots = [];

        foreach ($windows as $window) {
            $windowStart = Carbon::parse(sprintf('%s %s', $date->toDateString(), $window['start']));
            $windowEnd = Carbon::parse(sprintf('%s %s', $date->toDateString(), $window['end']));

            for ($cursor = $windowStart->copy(); $cursor->copy()->addMinutes($durationMinutes)->lte($windowEnd); $cursor->addMinutes($durationMinutes)) {
                $slotEnd = $cursor->copy()->addMinutes($durationMinutes);

                if ($cursor->lte(now())) {
                    continue;
                }

                if ($this->isSlotBooked($cursor, $slotEnd, $bookedAppointments, $durationMinutes)) {
                    continue;
                }

                $slots[$cursor->format('H:i')] = $cursor->format('h:i A');
            }
        }

        return array_values($slots);
    }

    private function isSlotBooked(Carbon $slotStart, Carbon $slotEnd, Collection $bookedAppointments, int $fallbackDurationMinutes): bool
    {
        foreach ($bookedAppointments as $appointment) {
            if (!$appointment->date || !$appointment->time) {
                continue;
            }

            $appointmentStart = Carbon::parse(sprintf('%s %s', $appointment->date, $appointment->time));
            $appointmentEnd = $appointmentStart->copy()->addMinutes(
                $this->durationForAppointment($appointment, $fallbackDurationMinutes)
            );

            if ($slotStart->lt($appointmentEnd) && $slotEnd->gt($appointmentStart)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeAppointmentType(?string $appointmentType): string
    {
        $appointmentType = strtolower((string) ($appointmentType ?: 'treatment'));

        return in_array($appointmentType, ['consultation', 'session', 'treatment'], true)
            ? $appointmentType
            : 'treatment';
    }

    private function canTransitionAppointment(string $from, string $to): bool
    {
        $allowed = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['completed', 'cancelled'],
            'completed' => [],
            'cancelled' => [],
        ];

        return in_array($to, $allowed[$from] ?? [], true);
    }

    private function normalizeSpecialty(?string $specialty): string
    {
        $specialty = strtolower((string) ($specialty ?: 'skin'));

        return in_array($specialty, ['skin', 'hair', 'nutrition'], true)
            ? $specialty
            : 'skin';
    }

    private function resolveDurationMinutes(array $schedule, string $appointmentType): int
    {
        $duration = data_get($schedule, "duration_minutes.{$appointmentType}")
            ?? data_get($schedule, "durations_minutes.{$appointmentType}")
            ?? data_get(self::DEFAULT_SLOTS, "duration_minutes.{$appointmentType}");

        return max(5, (int) $duration);
    }

    private function durationForAppointment(Appointment $appointment, int $fallbackDurationMinutes): int
    {
        if (!empty($appointment->duration_minutes)) {
            return max(5, (int) $appointment->duration_minutes);
        }

        $appointmentType = $this->normalizeAppointmentType($appointment->appointment_type ?? null);

        return $appointmentType === 'session' ? 60 : $fallbackDurationMinutes;
    }
}
