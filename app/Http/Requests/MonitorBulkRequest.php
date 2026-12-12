<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MonitorBulkRequest extends FormRequest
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
            'action' => ['required', Rule::in(['pause', 'resume', 'check', 'delete', 'assign_project'])],
            'monitor_ids' => ['required', 'array', 'min:1', 'max:200'],
            'monitor_ids.*' => ['integer', Rule::exists('monitors', 'id')],
            'project_id' => [
                Rule::requiredIf($this->input('action') === 'assign_project'),
                'nullable',
                'integer',
                Rule::exists('projects', 'id'),
            ],
        ];
    }
}
