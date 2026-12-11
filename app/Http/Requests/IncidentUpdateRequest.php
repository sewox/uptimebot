<?php

namespace App\Http\Requests;

use App\Enums\IncidentUpdateStatus;
use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncidentUpdateRequest extends FormRequest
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
        $incident = $this->route('incident');

        return [
            'status' => [
                'required',
                Rule::in(array_column(IncidentUpdateStatus::cases(), 'value')),
                function (string $attribute, mixed $value, \Closure $fail) use ($incident): void {
                    if ($incident instanceof Incident
                        && $incident->isOpen()
                        && $value === IncidentUpdateStatus::Resolved->value) {
                        $fail(__('Açık bir kesinti için çözüldü güncellemesi eklenemez. Kesinti hizmet düzelince otomatik kapanır.'));
                    }
                },
            ],
            'body' => ['required', 'string', 'max:2000'],
            'is_public' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_public' => $this->boolean('is_public')]);
    }
}
