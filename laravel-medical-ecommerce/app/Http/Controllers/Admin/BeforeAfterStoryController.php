<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BeforeAfterStory;
use App\Models\PatientProgressPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BeforeAfterStoryController extends Controller
{
    public function index()
    {
        return view('admin.before-after.index', [
            'stories' => BeforeAfterStory::query()->orderBy('sort_order')->latest()->paginate(20),
            'pendingSubmissions' => PatientProgressPhoto::query()
                ->with(['patient', 'user'])
                ->where('status', 'pending')
                ->latest()
                ->limit(12)
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $data['before_image'] = $request->file('before_image')->store('before-after', 'public');
        $data['after_image'] = $request->file('after_image')->store('before-after', 'public');
        BeforeAfterStory::create($data);

        return back()->with('success', 'تمت إضافة نتيجة قبل وبعد.');
    }

    public function update(Request $request, BeforeAfterStory $before_after)
    {
        $data = $this->validated($request, false);
        foreach (['before_image', 'after_image'] as $field) {
            if ($request->hasFile($field)) {
                Storage::disk('public')->delete($before_after->{$field});
                $data[$field] = $request->file($field)->store('before-after', 'public');
            }
        }
        $before_after->update($data);

        return back()->with('success', 'تم تحديث النتيجة.');
    }

    public function destroy(BeforeAfterStory $before_after)
    {
        Storage::disk('public')->delete([$before_after->before_image, $before_after->after_image]);
        $before_after->delete();

        return back()->with('success', 'تم حذف النتيجة.');
    }

    private function validated(Request $request, bool $imagesRequired): array
    {
        return $request->validate([
            'title_ar' => ['required', 'string', 'max:150'],
            'title_en' => ['required', 'string', 'max:150'],
            'description_ar' => ['nullable', 'string', 'max:600'],
            'description_en' => ['nullable', 'string', 'max:600'],
            'before_image' => [$imagesRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'after_image' => [$imagesRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'consent_confirmed' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);
    }
}
