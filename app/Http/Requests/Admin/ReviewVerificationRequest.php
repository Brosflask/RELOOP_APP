<?php

namespace App\Http\Requests\Admin;

use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;

/** Approve (note optional), reject or revoke (reason required). */
class ReviewVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole(RoleName::Admin);
    }

    public function rules(): array
    {
        $required = $this->route()?->getName() === 'admin.verifications.approve' ? 'nullable' : 'required';

        return ['note' => [$required, 'string', 'min:5', 'max:500']];
    }

    public function attributes(): array
    {
        return ['note' => 'reason'];
    }
}
