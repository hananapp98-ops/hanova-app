<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => 'required_without:file|nullable|string',
            'file' => 'required_without:message|nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'type' => 'nullable|in:text,image',
        ];
    }
}
