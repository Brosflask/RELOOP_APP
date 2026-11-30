<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SwitchRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isSuspended();
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in($this->user()->roleNames())],
        ];
    }

    public function messages(): array
    {
        return ['role.in' => 'You do not have that role.'];
    }
}
