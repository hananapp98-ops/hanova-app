<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Patient;
use App\Models\PatientNoteTemplate;
use App\Models\PatientMedicalFact;
use App\Models\PatientDocument;
use App\Models\PatientProgressPhoto;
use App\Models\BeforeAfterStory;
use App\Models\Notification;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('query', ''));
        $patients = Patient::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('record_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.patients.index', compact('patients', 'search'));
    }

    public function create()
    {
        $users = User::query()->orderBy('name')->get(['id', 'name', 'phone']);

        return view('admin.patients.create', compact('users'));
    }

    public function store(Request $request)
    {
        $patient = Patient::create($this->validatedData($request));

        return redirect()->route('admin.patients.show', $patient->id)
            ->with('success', __('admin.patient_created'));
    }

    public function edit(Patient $patient)
    {
        $users = User::query()->orderBy('name')->get(['id', 'name', 'phone']);

        return view('admin.patients.edit', compact('patient', 'users'));
    }

    public function update(Request $request, Patient $patient)
    {
        $patient->update($this->validatedData($request, $patient));

        return redirect()->route('admin.patients.show', $patient->id)
            ->with('success', __('admin.patient_updated'));
    }

    public function destroy(Patient $patient)
    {
        if ($patient->appointments()->exists()
            || $patient->documents()->exists()
            || $patient->progressPhotos()->exists()
            || $patient->medicalFacts()->exists()) {
            return back()->with('error', __('admin.patient_delete_blocked'));
        }

        DB::transaction(function () use ($patient): void {
            $user = $patient->user;

            if ($user !== null) {
                $archiveTag = 'deleted-'.$user->id.'-'.now()->format('YmdHis');

                // Preserve linked business history while freeing the original
                // phone and email so the patient can register again later.
                DB::table('users')->where('id', $user->id)->update([
                    'name' => $user->name.' [deleted #'.$user->id.']',
                    'phone' => $archiveTag.'-'.$user->phone,
                    'email' => $user->email === null
                        ? null
                        : $archiveTag.'@deleted.hanova.local',
                    'password' => Hash::make(Str::random(48)),
                    'phone_verified_at' => null,
                    'qverify_request_id' => null,
                    'qverify_expires_at' => null,
                    'remember_token' => null,
                    'updated_at' => now(),
                ]);

                $user->tokens()->delete();
                $user->deviceTokens()->delete();
            }

            $patient->delete();
        });

        return redirect()->route('admin.patients.index')->with('success', __('admin.patient_deleted'));
    }

    public function export()
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'wb');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Record code', 'Name', 'Phone', 'Age', 'Address', 'Registered at']);

            Patient::query()
                ->orderBy('id')
                ->cursor()
                ->each(function (Patient $patient) use ($handle) {
                    fputcsv($handle, [
                        $patient->record_code,
                        $patient->name,
                        $patient->phone,
                        $patient->age,
                        $patient->address,
                        optional($patient->created_at)->format('Y-m-d H:i'),
                    ]);
                });

            fclose($handle);
        }, 'hanova-patients-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function show($id, AuditService $auditService)
    {
        $patient = Patient::with([
            'user',
            'progressPhotos' => fn ($query) => $query->with('coupon')->latest(),
            'medicalFacts' => fn ($query) => $query->with('sourceMessage')->latest(),
            'documents' => fn ($query) => $query->with('consultation')->latest(),
            'appointments' => fn ($query) => $query->with('consultation')->latest('date'),
        ])->findOrFail($id);
        $auditService->record('patient_record.viewed', $patient);

        $noteTemplates = PatientNoteTemplate::where('is_active', true)->orderBy('code')->get();

        return view('admin.patients.show', compact('patient', 'noteTemplates'));
    }

    public function storeNoteTemplate(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:patient_note_templates,code'],
            'name' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:5000'],
        ]);
        PatientNoteTemplate::create($data + ['created_by' => $request->user()->id, 'is_active' => true]);
        return back()->with('success', 'تم حفظ القالب الطبي');
    }

    public function applyNoteTemplate(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'template_id' => ['required', 'exists:patient_note_templates,id'],
            'content' => ['required', 'string', 'max:10000'],
        ]);
        $template = PatientNoteTemplate::where('is_active', true)->findOrFail($data['template_id']);
        $patient->update([
            'notes' => trim(collect([$patient->notes, '['.$template->code.'] '.$data['content']])->filter()->join("\n\n")),
        ]);
        return back()->with('success', 'تمت إضافة القالب إلى ملاحظات المريضة ويمكن تعديلها من تعديل الملف');
    }

    public function approveProgressPhoto(PatientProgressPhoto $photo)
    {
        if ($photo->status !== 'pending') {
            return back()->with('success', __('admin.progress_already_reviewed'));
        }

        $coupon = null;

        if ($photo->consent_for_discount && $photo->user_id) {
            $coupon = Coupon::create([
                'code' => $this->makePhotoCouponCode($photo),
                'user_id' => $photo->user_id,
                'discount_type' => 'percentage',
                'discount_value' => $photo->discount_percent,
                'status' => 'active',
                'source' => 'before_after_photos',
                'expires_at' => now()->addMonths(3),
            ]);
        }

        $photo->update([
            'status' => 'approved',
            'coupon_id' => $coupon?->id,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $photo->patient->update([
            'image_before' => $photo->before_image,
            'image_after' => $photo->after_image,
            'progress_images_disk' => $photo->storage_disk,
        ]);

        if ($photo->user_id) {
            Notification::create([
                'user_id' => $photo->user_id,
                'title' => 'تم قبول صور المتابعة',
                'body' => $coupon
                    ? "تمت الموافقة على صورك وإضافة كوبون خصم {$photo->discount_percent}% إلى حسابك."
                    : 'تمت الموافقة على صور المتابعة الخاصة بك.',
                'type' => 'progress_photo_approved',
                'data' => ['progress_photo_id' => $photo->id],
                'is_read' => false,
            ]);
        }

        return back()->with('success', __('admin.progress_approved'));
    }

    public function rejectProgressPhoto(Request $request, PatientProgressPhoto $photo)
    {
        if ($photo->status !== 'pending') {
            return back()->with('success', __('admin.progress_already_reviewed'));
        }

        $data = $request->validate([
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $photo->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => $data['rejection_reason'] ?? null,
        ]);

        if ($photo->user_id) {
            Notification::create([
                'user_id' => $photo->user_id,
                'title' => 'تحديث طلب صور المتابعة',
                'body' => $photo->rejection_reason
                    ? 'تعذر قبول الصور: '.$photo->rejection_reason
                    : 'تعذر قبول صور المتابعة. يمكنك إرسال صور جديدة.',
                'type' => 'progress_photo_rejected',
                'data' => ['progress_photo_id' => $photo->id],
                'is_read' => false,
            ]);
        }

        return back()->with('success', __('admin.progress_rejected'));
    }

    public function publishProgressPhoto(PatientProgressPhoto $photo)
    {
        abort_unless(
            $photo->status === 'approved' && $photo->consent_for_publication,
            422,
            'يجب أن تكون الحالة مقبولة وأن تتضمن موافقة صريحة على النشر.'
        );

        if (BeforeAfterStory::where('source_progress_photo_id', $photo->id)->exists()) {
            return back()->with('success', 'هذه النتيجة مضافة إلى السلايدر مسبقاً.');
        }

        $sourceDisk = $photo->storage_disk ?: config('filesystems.medical_disk', 'local');
        $beforeExtension = pathinfo($photo->before_image, PATHINFO_EXTENSION) ?: 'jpg';
        $afterExtension = pathinfo($photo->after_image, PATHINFO_EXTENSION) ?: 'jpg';
        $beforePath = 'before-after/'.Str::uuid().'.'.$beforeExtension;
        $afterPath = 'before-after/'.Str::uuid().'.'.$afterExtension;

        Storage::disk('public')->put($beforePath, Storage::disk($sourceDisk)->get($photo->before_image));
        Storage::disk('public')->put($afterPath, Storage::disk($sourceDisk)->get($photo->after_image));

        BeforeAfterStory::create([
            'source_progress_photo_id' => $photo->id,
            'title_ar' => 'نتيجة قبل وبعد',
            'title_en' => 'Before and after result',
            'description_ar' => 'نتيجة حقيقية منشورة بموافقة صاحبتها.',
            'description_en' => 'A real result shared with the patient’s consent.',
            'before_image' => $beforePath,
            'after_image' => $afterPath,
            'consent_confirmed' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        return back()->with('success', 'تمت إضافة النتيجة إلى سلايدر الرئيسية ويمكن تعديلها من قسم قبل وبعد.');
    }

    public function updateMedicalFactStatus(Request $request, PatientMedicalFact $fact)
    {
        $data = $request->validate([
            'status' => 'required|in:suggested,confirmed,ignored',
        ]);

        $fact->update($data);

        return back()->with('success', __('admin.medical_fact_updated'));
    }

    public function storeDocument(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'file' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp,pdf',
            'notes' => 'nullable|string|max:1000',
        ]);

        $file = $data['file'];
        $disk = config('filesystems.medical_disk', 'local');
        $path = $file->store('patient-documents/'.$patient->id, $disk);

        PatientDocument::create([
            'patient_id' => $patient->id,
            'user_id' => $patient->user_id,
            'document_type' => str_starts_with((string) $file->getMimeType(), 'image/') ? 'clinical_photo' : 'medical_file',
            'file_path' => $path,
            'storage_disk' => $disk,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', __('admin.patient_file_uploaded'));
    }

    private function makePhotoCouponCode(PatientProgressPhoto $photo): string
    {
        do {
            $code = 'PHOTO-' . $photo->user_id . '-' . Str::upper(Str::random(6));
        } while (Coupon::where('code', $code)->exists());

        return $code;
    }

    private function validatedData(Request $request, ?Patient $patient = null): array
    {
        return $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'age' => ['nullable', 'integer', 'min:0', 'max:130'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
