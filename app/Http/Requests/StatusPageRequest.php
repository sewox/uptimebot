<?php

namespace App\Http\Requests;

use App\Enums\StatusPageVisibility;
use Closure;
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
            'visibility' => ['sometimes', Rule::enum(StatusPageVisibility::class)],
            'password' => [
                Rule::requiredIf(
                    fn (): bool => $this->input('visibility') === StatusPageVisibility::Password->value
                        && $this->route('status_page') === null,
                ),
                'nullable',
                'string',
                'min:6',
                'max:255',
            ],
            'custom_domain' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^(?=.{1,253}$)([a-zA-Z0-9-]{1,63}\.)+[a-zA-Z]{2,}$/i',
                Rule::unique('status_pages', 'custom_domain')->ignore($statusPage?->id),
            ],
            'logo_url' => ['nullable', 'url', 'max:2048'],
            'logo_file' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'logo_remove' => ['boolean'],
            'support_url' => ['nullable', 'url', 'max:2048'],
            'announcement' => ['nullable', 'string', 'max:500'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'show_uptime_bars' => ['boolean'],
            'show_incident_history' => ['boolean'],
            'show_maintenance' => ['boolean'],
            'show_subscribe_form' => ['boolean'],
            'show_powered_by' => ['boolean'],
            'custom_css' => [
                'nullable',
                'string',
                'max:10000',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && stripos($value, '</style') !== false) {
                        $fail(__('Özel CSS, </style> etiketi içeremez.'));
                    }
                },
            ],
            'monitors' => ['array'],
            'monitors.*.id' => ['required', 'integer', Rule::exists('monitors', 'id')],
            'monitors.*.override_status' => ['nullable', Rule::in(['operational', 'degraded', 'down', 'maintenance'])],
            'monitors.*.override_message' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $customDomain = strtolower(rtrim(trim((string) $this->input('custom_domain', '')), '.'));
        $this->merge(['custom_domain' => $customDomain !== '' ? $customDomain : null]);

        $monitors = collect($this->input('monitors', []))
            ->map(function (mixed $monitor): array {
                if (is_array($monitor)) {
                    return [
                        'id' => (int) ($monitor['id'] ?? 0),
                        'override_status' => ($monitor['override_status'] ?? null) ?: null,
                        'override_message' => ($monitor['override_message'] ?? null) ?: null,
                    ];
                }

                return [
                    'id' => (int) $monitor,
                    'override_status' => null,
                    'override_message' => null,
                ];
            })
            ->values()
            ->all();

        $this->merge(['monitors' => $monitors]);

        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'logo_remove' => $this->boolean('logo_remove'),
            'show_uptime_bars' => $this->boolean('show_uptime_bars', true),
            'show_incident_history' => $this->boolean('show_incident_history', true),
            'show_maintenance' => $this->boolean('show_maintenance', true),
            'show_subscribe_form' => $this->boolean('show_subscribe_form', true),
            'show_powered_by' => $this->boolean('show_powered_by', true),
        ]);
    }
}
