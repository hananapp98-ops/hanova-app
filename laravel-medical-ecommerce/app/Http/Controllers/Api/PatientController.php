<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Patient\StorePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use App\Services\PatientService;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    protected PatientService $patientService;

    public function __construct(PatientService $patientService)
    {
        $this->patientService = $patientService;
    }

    /**
     * Display a listing of patients.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user?->hasAnyRole(['admin', 'staff'])) {
            $patients = $this->patientService->getAllPatients();
        } elseif ($user?->hasRole('doctor')) {
            $patients = Patient::query()
                ->where(fn ($query) => $query
                    ->whereHas('appointments', fn ($appointments) => $appointments->where('doctor_id', $user->id))
                    ->orWhereHas('consultations', fn ($consultations) => $consultations->where('doctor_id', $user->id)))
                ->latest()
                ->paginate(15);
        } else {
            $patients = Patient::where('user_id', $user->id)
                ->with(['progressPhotos' => fn ($query) => $query->with('coupon')->latest()])
                ->latest()
                ->paginate(15);
        }

        return PatientResource::collection($patients);
    }

    /**
     * Store a newly created patient profile.
     */
    public function store(StorePatientRequest $request)
    {
        $payload = $request->validated();
        $payload['user_id'] = $request->user()->id;

        $patient = $this->patientService->createPatient($payload);

        return new PatientResource($patient);
    }

    /**
     * Display the specified patient profile.
     */
    public function show($id)
    {
        $patient = $this->patientService->getPatientById($id);
        $this->authorizePatientAccess($patient, request()->user());

        return new PatientResource($patient);
    }

    /**
     * Update the specified patient profile.
     */
    public function update(Request $request, $id)
    {
        $patient = $this->patientService->getPatientById($id);
        $this->authorizePatientAccess($patient, $request->user());

        if ($request->has('phone')) {
            $request->merge([
                'phone' => PhoneNumber::normalize($request->input('phone')),
            ]);
        }

        $payload = $request->validate([
            'name' => 'sometimes|string|max:255',
            'age' => 'sometimes|integer|min:0',
            'phone' => ['sometimes', 'string', 'regex:'.PhoneNumber::VALIDATION_REGEX],
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'medical_file' => 'nullable|file|mimes:jpeg,png,jpg,pdf,doc,docx|max:5120',
            'image_before' => 'nullable|image|max:5120',
            'image_after' => 'nullable|image|max:5120',
        ]);

        $updatedPatient = $this->patientService->updatePatient($patient, $payload);

        return new PatientResource($updatedPatient);
    }

    /**
     * Remove the specified patient profile.
     */
    public function destroy($id)
    {
        abort_if(request()->user()?->hasRole('doctor'), 403);

        $patient = $this->patientService->getPatientById($id);
        $this->authorizePatientAccess($patient, request()->user());

        $this->patientService->deletePatient($patient);

        return response()->json(['message' => 'Patient profile deleted successfully'], 204);
    }

    private function authorizePatientAccess(Patient $patient, $user): void
    {
        if ($user?->hasAnyRole(['admin', 'staff'])) {
            return;
        }

        if ($user?->hasRole('doctor') && (
            $patient->appointments()->where('doctor_id', $user->id)->exists()
            || $patient->consultations()->where('doctor_id', $user->id)->exists()
        )) {
            return;
        }

        if ((int) $patient->user_id !== (int) $user->id) {
            abort(403);
        }
    }

    private function isStaff($user): bool
    {
        return $user?->hasAnyRole(['admin', 'staff', 'doctor']);
    }
}
