<?php

namespace App\Http\Controllers;

use App\Enums\ChannelType;
use App\Http\Requests\NotificationChannelRequest;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Monitoring\AlertNotifier;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class NotificationChannelController extends Controller
{
    public function index(): Response
    {
        $channels = NotificationChannel::query()
            ->withCount('monitors')
            ->orderBy('name')
            ->get()
            ->map(fn (NotificationChannel $channel): array => [
                'id' => $channel->id,
                'name' => $channel->name,
                'type' => $channel->type->value,
                'type_label' => $channel->type->label(),
                'summary' => $channel->summary(),
                'is_active' => $channel->is_active,
                'monitors_count' => $channel->monitors_count,
            ]);

        $logs = NotificationLog::query()
            ->with(['channel', 'monitor'])
            ->latest()
            ->limit(40)
            ->get()
            ->map(fn (NotificationLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'status' => $log->status,
                'error' => $log->error,
                'channel' => $log->channel?->name,
                'monitor' => $log->monitor?->name,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Notifications/Index', [
            'channels' => $channels,
            'logs' => $logs,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Notifications/Form', [
            'channel' => null,
            'types' => $this->typeOptions(),
        ]);
    }

    public function store(NotificationChannelRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $type = ChannelType::from($data['type']);

        $channel = NotificationChannel::create([
            'name' => $data['name'],
            'type' => $type,
            'config' => $this->configFrom($data, $type),
            'is_active' => $data['is_active'],
        ]);

        AuditLogger::record('notification_channel.created', $channel, $channel->name);

        return redirect()->route('notifications.index')->with('success', __('Bildirim kanalı oluşturuldu.'));
    }

    public function edit(NotificationChannel $channel): Response
    {
        return Inertia::render('Notifications/Form', [
            'channel' => [
                'id' => $channel->id,
                'name' => $channel->name,
                'type' => $channel->type->value,
                'is_active' => $channel->is_active,
                'config' => $channel->config,
            ],
            'types' => $this->typeOptions(),
        ]);
    }

    public function update(NotificationChannelRequest $request, NotificationChannel $channel): RedirectResponse
    {
        $data = $request->validated();
        $type = ChannelType::from($data['type']);

        $channel->update([
            'name' => $data['name'],
            'type' => $type,
            'config' => $this->configFrom($data, $type),
            'is_active' => $data['is_active'],
        ]);

        AuditLogger::record('notification_channel.updated', $channel, $channel->name);

        return redirect()->route('notifications.index')->with('success', __('Bildirim kanalı güncellendi.'));
    }

    public function destroy(NotificationChannel $channel): RedirectResponse
    {
        AuditLogger::record('notification_channel.deleted', $channel, $channel->name);

        $channel->delete();

        return back()->with('success', __('Bildirim kanalı silindi.'));
    }

    public function test(NotificationChannel $channel, AlertNotifier $notifier): RedirectResponse
    {
        try {
            $notifier->sendTest($channel);
        } catch (Throwable $exception) {
            return back()->with('error', __('Test bildirimi gönderilemedi: :message', ['message' => $exception->getMessage()]));
        }

        return back()->with('success', __('Test bildirimi gönderildi. Gelen kutunuzu kontrol edin.'));
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function typeOptions(): array
    {
        return collect(ChannelType::cases())
            ->map(fn (ChannelType $type): array => ['value' => $type->value, 'label' => $type->label()])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function configFrom(array $data, ChannelType $type): array
    {
        return match ($type) {
            ChannelType::Email => [
                'recipients' => $data['recipients'] ?? '',
            ],
            ChannelType::Telegram => [
                'bot_token' => $data['bot_token'] ?? '',
                'chat_id' => $data['chat_id'] ?? '',
            ],
            ChannelType::Webhook => [
                'url' => $data['url'] ?? '',
                'secret' => $data['secret'] ?? null,
            ],
            ChannelType::Slack, ChannelType::Discord, ChannelType::Teams => [
                'webhook_url' => $data['webhook_url'] ?? '',
            ],
            ChannelType::Pushover => [
                'api_token' => $data['pushover_token'] ?? '',
                'user_key' => $data['pushover_user'] ?? '',
            ],
            ChannelType::Ntfy => [
                'server_url' => $data['ntfy_server'] ?? 'https://ntfy.sh',
                'topic' => $data['ntfy_topic'] ?? '',
                'token' => $data['ntfy_token'] ?? null,
            ],
        };
    }
}
