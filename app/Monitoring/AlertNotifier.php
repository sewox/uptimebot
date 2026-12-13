<?php

namespace App\Monitoring;

use App\Enums\ChannelType;
use App\Mail\IncidentAlertMail;
use App\Mail\TestAlertMail;
use App\Models\Incident;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Models\PushSubscription;
use App\Support\WebPushSender;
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

    public function incidentReminder(Incident $incident): void
    {
        $this->notify($incident, 'incident_reminder');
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

        $this->pushToUsers($incident, $event);
    }

    private function pushToUsers(Incident $incident, string $event): void
    {
        $title = $this->eventTitle($event);
        $body = $this->plainText($incident, $event);
        $url = route('incidents.show', $incident);

        $query = PushSubscription::query();

        if ($incident->assigned_to) {
            $query->where('user_id', $incident->assigned_to);
        }

        $sender = app(WebPushSender::class);

        $query->get()->each(function (PushSubscription $subscription) use ($sender, $title, $body, $url): void {
            $sender->send($subscription, $title, $body, $url);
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
                ChannelType::Teams => $this->sendTeams($channel, $incident, $event),
                ChannelType::Pushover => $this->sendPushover($channel, $incident, $event),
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

    private function isDownEvent(string $event): bool
    {
        return in_array($event, ['incident_opened', 'incident_reminder'], true);
    }

    private function eventTitle(string $event): string
    {
        return match ($event) {
            'incident_opened' => __('Kesinti başladı'),
            'incident_reminder' => __('Kesinti devam ediyor'),
            default => __('Hizmet yeniden çalışıyor'),
        };
    }

    private function telegramText(Incident $incident, string $event): string
    {
        $monitor = $incident->monitor;
        $emoji = match ($event) {
            'incident_opened' => '🔴',
            'incident_reminder' => '🟡',
            default => '🟢',
        };
        $title = $this->eventTitle($event);

        $lines = [
            "{$emoji} <b>{$title}</b>",
            '<b>'.e($monitor->name).'</b>',
            e($monitor->displayTarget()),
        ];

        if ($this->isDownEvent($event)) {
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
                    : $this->eventTitle($event),
                'Priority' => match ($event) {
                    'incident_opened' => '5',
                    'incident_reminder' => '4',
                    default => '3',
                },
                'Tags' => $event === 'incident_resolved' ? 'white_check_mark' : 'rotating_light',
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

    private function sendTeams(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        $webhookUrl = (string) ($channel->config['webhook_url'] ?? '');

        if (filter_var($webhookUrl, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException(__('Microsoft Teams kanalı için geçerli bir webhook URL tanımlı değil.'));
        }

        if ($incident === null) {
            $title = __('UptimeBot test bildirimi');
            $text = __('UptimeBot test bildirimi');
            $color = '1a7f37';
        } else {
            $title = $this->eventTitle($event);
            $text = $this->plainText($incident, $event);
            $color = match ($event) {
                'incident_opened' => 'cf222e',
                'incident_reminder' => 'bf8700',
                default => '1a7f37',
            };
        }

        Http::timeout(10)
            ->post($webhookUrl, [
                '@type' => 'MessageCard',
                '@context' => 'http://schema.org/extensions',
                'summary' => $title,
                'themeColor' => $color,
                'title' => $title,
                'text' => $text,
            ])
            ->throw();
    }

    private function sendPushover(NotificationChannel $channel, ?Incident $incident, string $event): void
    {
        $token = (string) ($channel->config['api_token'] ?? '');
        $userKey = (string) ($channel->config['user_key'] ?? '');

        if ($token === '' || $userKey === '') {
            throw new RuntimeException(__('Pushover kanalında uygulama tokenı veya kullanıcı anahtarı eksik.'));
        }

        Http::timeout(10)
            ->asForm()
            ->post('https://api.pushover.net/1/messages.json', [
                'token' => $token,
                'user' => $userKey,
                'title' => $incident === null ? __('UptimeBot test bildirimi') : $this->eventTitle($event),
                'message' => $incident === null
                    ? __('UptimeBot test bildirimi')
                    : $this->plainText($incident, $event),
                'priority' => $event === 'incident_resolved' ? 0 : 1,
            ])
            ->throw();
    }

    private function plainText(Incident $incident, string $event): string
    {
        $monitor = $incident->monitor;
        $emoji = match ($event) {
            'incident_opened' => '🔴',
            'incident_reminder' => '🟡',
            default => '🟢',
        };
        $title = "{$emoji} ".$this->eventTitle($event);

        $lines = [
            $title,
            $monitor->name,
            $monitor->displayTarget(),
        ];

        if ($this->isDownEvent($event)) {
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
