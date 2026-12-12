<?php

namespace App\Http\Requests;

use App\Enums\ChannelType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationChannelRequest extends FormRequest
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
        $type = $this->input('type');

        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_column(ChannelType::cases(), 'value'))],
            'is_active' => ['boolean'],
            'recipients' => [
                Rule::requiredIf($type === ChannelType::Email->value),
                'nullable',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    foreach (explode(',', (string) $value) as $email) {
                        if (filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
                            $fail(__('Geçersiz e-posta adresi: :email', ['email' => trim($email)]));
                        }
                    }
                },
            ],
            'bot_token' => [
                Rule::requiredIf($type === ChannelType::Telegram->value),
                'nullable',
                'string',
                'max:255',
            ],
            'chat_id' => [
                Rule::requiredIf($type === ChannelType::Telegram->value),
                'nullable',
                'string',
                'max:100',
            ],
            'url' => [
                Rule::requiredIf($type === ChannelType::Webhook->value),
                'nullable',
                'url:http,https',
                'max:2048',
            ],
            'webhook_url' => [
                Rule::requiredIf(in_array($type, [ChannelType::Slack->value, ChannelType::Discord->value, ChannelType::Teams->value], true)),
                'nullable',
                'url:http,https',
                'max:2048',
            ],
            'pushover_token' => [
                Rule::requiredIf($type === ChannelType::Pushover->value),
                'nullable',
                'string',
                'max:255',
            ],
            'pushover_user' => [
                Rule::requiredIf($type === ChannelType::Pushover->value),
                'nullable',
                'string',
                'max:255',
            ],
            'ntfy_server' => ['nullable', 'url:http,https', 'max:2048'],
            'ntfy_topic' => [
                Rule::requiredIf($type === ChannelType::Ntfy->value),
                'nullable',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
            'ntfy_token' => ['nullable', 'string', 'max:255'],
            'secret' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
