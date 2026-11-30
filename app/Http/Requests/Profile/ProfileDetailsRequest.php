<?php

namespace App\Http\Requests\Profile;

use App\Enums\GhanaRegion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->gps_address)) {
            $this->merge(['gps_address' => strtoupper(trim($this->gps_address))]);
        }
    }

    public function rules(): array
    {
        return [
            'region' => ['nullable', Rule::enum(GhanaRegion::class)],
            'town' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'gps_address' => ['nullable', 'string', 'regex:/^[A-Z]{2}-\d{3,4}-\d{3,4}$/'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'business_registration_number' => ['nullable', 'string', 'max:50'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['gps_address.regex' => 'Use the Ghana Post GPS format, for example GA-123-4567.'];
    }
}
