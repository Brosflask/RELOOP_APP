<?php

namespace App\Http\Requests\Community;

use Illuminate\Foundation\Http\FormRequest;

// Developer 1: writing a post for the Community feed.
class StoreCommunityPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'required_without:photo', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'listing_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required_without' => 'Write something or add a photo.',
            'photo.max' => 'That photo is too large. Choose one under 8 MB.',
        ];
    }
}
