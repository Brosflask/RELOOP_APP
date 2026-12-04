<?php

namespace App\Http\Requests\Profile;

use App\Enums\IdDocumentType;
use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(array_map(fn (RoleName $role) => $role->value, RoleName::verifiable()))],
            'id_type' => ['required', Rule::enum(IdDocumentType::class)],
            'id_number' => ['required', 'string', 'min:4', 'max:60', 'regex:/^[A-Za-z0-9\-\/ ]+$/'],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'document.max' => 'The document must be 5 MB or smaller.',
            'document.mimes' => 'Upload a photo (JPG or PNG) or a PDF.',
        ];
    }
}
