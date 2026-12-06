<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $statusPage = $this->route('status_page');

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:80',
                'alpha_dash',
                Rule::unique('status_pages', 'slug')->ignore($statusPage?->id),
            ],
            'headline' => ['nullable', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:500'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_published' => ['boolean'],
            'monitors' => ['array'],
            'monitors.*' => ['integer', Rule::exists('monitors', 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_published' => $this->boolean('is_published')]);
    }
}
