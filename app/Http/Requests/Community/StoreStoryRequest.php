<?php

namespace App\Http\Requests\Community;

use App\Enums\StoryBackground;
use App\Enums\StoryFont;
use App\Enums\StoryKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Developer 1: sharing a text or photo story.
class StoreStoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(StoryKind::class)],
            'body' => ['nullable', 'required_if:kind,text', 'string', 'max:250'],
            'background' => ['nullable', Rule::enum(StoryBackground::class)],
            'font' => ['nullable', Rule::enum(StoryFont::class)],
            'photo' => ['nullable', 'required_if:kind,photo', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'caption' => ['nullable', 'string', 'max:200'],
            'listing_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required_if' => 'Write something for your story.',
            'photo.required_if' => 'Choose a photo for your story.',
            'photo.max' => 'That photo is too large. Choose one under 8 MB.',
        ];
    }
}
