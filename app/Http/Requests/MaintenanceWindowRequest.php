<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaintenanceWindowRequest extends FormRequest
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
        return [
            'monitor_id' => ['required', 'integer', Rule::exists('monitors', 'id')],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'monitor_id.required' => __('Bir monitör seçmelisin.'),
            'title.required' => __('Bakım için kısa bir başlık gir.'),
            'starts_at.required' => __('Başlangıç zamanı gerekli.'),
            'ends_at.required' => __('Bitiş zamanı gerekli.'),
            'ends_at.after' => __('Bitiş zamanı başlangıçtan sonra olmalı.'),
        ];
    }
}
