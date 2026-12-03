<?php

namespace App\Http\Requests\Profile;

use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isSuspended();
    }

    public function rules(): array
    {
        $allowed = array_map(fn (RoleName $role) => $role->value, RoleName::selfAssignable());

        return [
            'role' => ['required', 'string', Rule::in($allowed), Rule::notIn($this->user()->roleNames())],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'Choose one of the listed roles.',
            'role.not_in' => 'You already have this role.',
        ];
    }
}
