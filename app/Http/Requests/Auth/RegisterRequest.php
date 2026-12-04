<?php

namespace App\Http\Requests\Auth;

use App\Enums\RoleName;
use App\Models\User;
use App\Rules\GhanaPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => User::normalisePhone($this->input('phone')),
            'roles' => array_values(array_unique((array) $this->input('roles', []))),
        ]);
    }

    public function rules(): array
    {
        $allowed = array_map(fn (RoleName $role) => $role->value, RoleName::selfAssignable());

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', new GhanaPhone, Rule::unique(User::class)],
            'roles' => ['required', 'array', 'min:1', 'max:'.count($allowed)],
            'roles.*' => ['string', Rule::in($allowed)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'roles.required' => 'Choose at least one way you will use Reloop.',
            'roles.*.in' => 'That role cannot be chosen at sign-up.',
            'phone.unique' => 'An account already uses this phone number.',
        ];
    }
}
