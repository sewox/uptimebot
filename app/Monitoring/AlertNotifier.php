<?php

namespace App\Monitoring;

use App\Enums\ChannelType;
use App\Mail\IncidentAlertMail;
use App\Mail\TestAlertMail;
use App\Models\Incident;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AlertNotifier
{
    public function incidentOpened(Incident $incident): void
    {
        $this->notify($incident, 'incident_opened');
    }

    public function incidentResolved(Incident $incident): void
    {
        $this->notify($incident, 'incident_resolved');
    }

    public function sendTest(NotificationChannel $channel): void
    {
        $this->deliver($channel, null, 'test');
    }

    private function notify(Incident $incident, string $event): void
    {
        $incident->loadMissing('monitor.project');
        $monitor = $incident->monitor;

        if ($monitor === null) {
            return;
        }

        $monitor->notificationChannels()
            ->where('is_active', true)
            ->get()
            ->each(function (NotificationChannel $channel) use ($incident, $event): void {
                $this->deliver($channel, $incident, $event);
            });
    }

    private function deliver(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        try {
            match ($channel->type) {
                ChannelType::Email => $this->sendEmail($channel, $incident, $event),
                ChannelType::Telegram => $this->sendTelegram($channel, $incident, $event),
                ChannelType::Webhook => $this->sendWebhook($channel, $incident, $event),
                ChannelType::Slack => $this->sendSlack($channel, $incident, $event),
                ChannelType::Discord => $this->sendDiscord($channel, $incident, $event),
                ChannelType::Ntfy => $this->sendNtfy($channel, $incident, $event),
            };

            $this->log($channel, $incident, $event, 'sent');
        } catch (Throwable $exception) {
            $this->log($channel, $incident, $event, 'failed', $exception->getMessage());

            if ($event === 'test') {
                throw $exception;
            }
        }
    }

    private function sendEmail(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        $recipients = collect(explode(',', (string) ($channel->config['recipients'] ?? '')))
            ->map(fn (string $email): string => trim($email))
            ->filter(fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->values()
            ->all();

        if ($recipients === []) {
            throw new RuntimeException(__('E-posta kanalında geçerli bir alıcı tanımlı değil.'));
        }

        if ($incident === null) {
            Mail::to($recipients)->send(new TestAlertMail($channel->name));
        } else {
            Mail::to($recipients)->send(new IncidentAlertMail($incident, $event));
        }
    }

    private function sendTelegram(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        $token = (string) ($channel->config['bot_token'] ?? '');
        $chatId = (string) ($channel->config['chat_id'] ?? '');

        if ($token === '' || $chatId === '') {
            throw new RuntimeException(__('Telegram kanalında bot token veya chat ID eksik.'));
        }

        $text = $incident === null
            ? __('✅ <b>UptimeBot test bildirimi</b>')
            : $this->telegramText($incident, $event);

        Http::timeout(10)
            ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ])
            ->throw();
    }

    private function telegramText(Incident $incident, string $event): string
    {
        $monitor = $incident->monitor;
        $emoji = $event === 'incident_opened' ? '🔴' : '🟢';
        $title = $event === 'incident_opened' ? __('Kesinti başladı') : __('Hizmet yeniden çalışıyor');

        $lines = [
            "{$emoji} <b>{$title}</b>",
            '<b>'.e($monitor->name).'</b>',
            e($monitor->displayTarget()),
        ];

        if ($event === 'incident_opened') {
            $lines[] = __('Sebep: :reason', ['reason' => e((string) $incident->message)]);
        } else {
            $lines[] = __('Kesinti süresi: :duration', ['duration' => $this->humanDuration((int) $incident->duration_seconds)]);
        }

        $lines[] = __('Zaman: :time', ['time' => now()->format('d.m.Y H:i')]);

        return implode("\n", $lines);
    }

    private function sendWebhook(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        $url = (string) ($channel->config['url'] ?? '');

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException(__('Webhook için geçerli bir URL tanımlı değil.'));
        }

        $payload = $incident === null
            ? ['event' => 'test', 'sent_at' => now()->toIso8601String()]
            : [
                'event' => $event,
                'sent_at' => now()->toIso8601String(),
                'monitor' => [
                    'id' => $incident->monitor->id,
                    'name' => $incident->monitor->name,
                    'url' => $incident->monitor->displayTarget(),
                    'status' => $incident->monitor->status->value,
                ],
                'incident' => [
                    'id' => $incident->id,
                    'status' => $incident->status->value,
                    'cause' => $incident->cause,
                    'message' => $incident->message,
                    'started_at' => $incident->started_at->toIso8601String(),
                    'resolved_at' => $incident->resolved_at?->toIso8601String(),
                    'duration_seconds' => $incident->duration_seconds,
                ],
            ];

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $request = Http::timeout(10)->acceptJson();

        $secret = (string) ($channel->config['secret'] ?? '');

        if ($secret !== '') {
            $request = $request->withHeaders([
                'X-UptimeBot-Signature' => hash_hmac('sha256', $body, $secret),
            ]);
        }

        $request->withBody($body, 'application/json')->post($url)->throw();
    }

    private function sendSlack(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        $webhookUrl = (string) ($channel->config['webhook_url'] ?? '');

        if (filter_var($webhookUrl, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException(__('Slack kanalı için geçerli bir webhook URL tanımlı değil.'));
        }

        $text = $incident === null
            ? __('✅ UptimeBot test bildirimi')
            : $this->plainText($incident, $event);

        Http::timeout(10)
            ->post($webhookUrl, ['text' => $text])
            ->throw();
    }

    private function sendDiscord(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        $webhookUrl = (string) ($channel->config['webhook_url'] ?? '');

        if (filter_var($webhookUrl, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException(__('Discord kanalı için geçerli bir webhook URL tanımlı değil.'));
        }

        $text = $incident === null
            ? __('✅ UptimeBot test bildirimi')
            : $this->plainText($incident, $event);

        Http::timeout(10)
            ->post($webhookUrl, ['content' => $text])
            ->throw();
    }

    private function sendNtfy(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        $serverUrl = rtrim((string) ($channel->config['server_url'] ?? 'https://ntfy.sh'), '/');
        $topic = trim((string) ($channel->config['topic'] ?? ''));

        if (filter_var($serverUrl, FILTER_VALIDATE_URL) === false || $topic === '') {
            throw new RuntimeException(__('ntfy kanalı için sunucu adresi ve topic tanımlı olmalı.'));
        }

        $text = $incident === null
            ? __('✅ UptimeBot test bildirimi')
            : $this->plainText($incident, $event);

        $request = Http::timeout(10)
            ->withHeaders([
                'Title' => $incident === null
                    ? __('UptimeBot test bildirimi')
                    : ($event === 'incident_opened' ? __('Kesinti başladı') : __('Hizmet yeniden çalışıyor')),
                'Priority' => $event === 'incident_opened' ? '5' : '3',
                'Tags' => $event === 'incident_opened' ? 'rotating_light' : 'white_check_mark',
            ]);

        $token = (string) ($channel->config['token'] ?? '');

        if ($token !== '') {
            $request = $request->withToken($token);
        }

        $request
            ->withBody($text, 'text/plain')
            ->post($serverUrl.'/'.$topic)
            ->throw();
    }

    private function plainText(Incident $incident, string $event): string
    {
        $monitor = $incident->monitor;
        $title = $event === 'incident_opened' ? __('🔴 Kesinti başladı') : __('🟢 Hizmet yeniden çalışıyor');

        $lines = [
            $title,
            $monitor->name,
            $monitor->displayTarget(),
        ];

        if ($event === 'incident_opened') {
            $lines[] = __('Sebep: :reason', ['reason' => (string) $incident->message]);
        } else {
            $lines[] = __('Kesinti süresi: :duration', ['duration' => $this->humanDuration((int) $incident->duration_seconds)]);
        }

        $lines[] = __('Zaman: :time', ['time' => now()->format('d.m.Y H:i')]);

        return implode("\n", $lines);
    }

    private function log(
        NotificationChannel $channel,
        ?Incident $incident,
        string $event,
        string $status,
        ?string $error = null,
    ): void {
        NotificationLog::create([
            'monitor_id' => $incident?->monitor_id,
            'incident_id' => $incident?->id,
            'notification_channel_id' => $channel->id,
            'event' => $event,
            'status' => $status,
            'error' => $error === null ? null : Str::limit($error, 1000),
        ]);
    }

    private function humanDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return __(':seconds sn', ['seconds' => $seconds]);
        }

        $minutes = intdiv($seconds, 60);

        if ($minutes < 60) {
            return __(':minutes dk', ['minutes' => $minutes]);
        }

        $hours = intdiv($minutes, 60);

        if ($hours < 24) {
            return __(':hours sa :minutes dk', ['hours' => $hours, 'minutes' => $minutes % 60]);
        }

        return __(':days gün :hours sa', ['days' => intdiv($hours, 24), 'hours' => $hours % 24]);
    }
}
