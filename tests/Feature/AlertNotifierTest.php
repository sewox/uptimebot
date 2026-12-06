<?php

namespace Tests\Feature;

use App\Mail\TestAlertMail;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Monitoring\AlertNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AlertNotifierTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_test_notification_is_sent_and_logged(): void
    {
        Mail::fake();

        $channel = NotificationChannel::factory()->email()->create();

        app(AlertNotifier::class)->sendTest($channel);

        Mail::assertSent(TestAlertMail::class, fn (TestAlertMail $mail): bool => $mail->hasTo('ekip@example.com'));

        $this->assertDatabaseHas('notification_logs', [
            'notification_channel_id' => $channel->id,
            'event' => 'test',
            'status' => 'sent',
        ]);
    }

    public function test_telegram_test_notification_uses_configured_chat(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true]),
        ]);

        $channel = NotificationChannel::factory()->telegram()->create();

        app(AlertNotifier::class)->sendTest($channel);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/sendMessage')
            && $request['chat_id'] === '-100123');

        $this->assertDatabaseHas('notification_logs', [
            'notification_channel_id' => $channel->id,
            'status' => 'sent',
        ]);
    }

    public function test_webhook_payload_is_signed_with_the_configured_secret(): void
    {
        Http::fake([
            'https://example.com/*' => Http::response(['ok' => true]),
        ]);

        $channel = NotificationChannel::factory()->create([
            'config' => [
                'url' => 'https://example.com/hooks/uptime',
                'secret' => 'cok-gizli-anahtar',
            ],
        ]);

        app(AlertNotifier::class)->sendTest($channel);

        Http::assertSent(function (Request $request): bool {
            $signature = $request->header('X-UptimeBot-Signature')[0] ?? null;

            return $request->url() === 'https://example.com/hooks/uptime'
                && $request->body() !== ''
                && $signature === hash_hmac('sha256', $request->body(), 'cok-gizli-anahtar');
        });

        $this->assertSame(1, NotificationLog::query()->where('status', 'sent')->count());
    }

    public function test_slack_notification_posts_to_the_configured_webhook(): void
    {
        Http::fake([
            'https://hooks.slack.com/*' => Http::response(['ok' => true]),
        ]);

        $channel = NotificationChannel::factory()->slack()->create();

        app(AlertNotifier::class)->sendTest($channel);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://hooks.slack.com/services/test'
            && $request['text'] === '✅ UptimeBot test bildirimi');

        $this->assertDatabaseHas('notification_logs', [
            'notification_channel_id' => $channel->id,
            'status' => 'sent',
        ]);
    }

    public function test_discord_notification_posts_to_the_configured_webhook(): void
    {
        Http::fake([
            'https://discord.com/*' => Http::response(['ok' => true]),
        ]);

        $channel = NotificationChannel::factory()->discord()->create();

        app(AlertNotifier::class)->sendTest($channel);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://discord.com/api/webhooks/test'
            && $request['content'] === '✅ UptimeBot test bildirimi');

        $this->assertDatabaseHas('notification_logs', [
            'notification_channel_id' => $channel->id,
            'status' => 'sent',
        ]);
    }

    public function test_ntfy_notification_posts_to_the_topic_with_bearer_token(): void
    {
        Http::fake([
            'https://ntfy.sh/*' => Http::response('ok'),
        ]);

        $channel = NotificationChannel::factory()->ntfy()->create();

        app(AlertNotifier::class)->sendTest($channel);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://ntfy.sh/uptimebot-test'
            && $request->hasHeader('Authorization', 'Bearer tk_test')
            && $request->body() === '✅ UptimeBot test bildirimi');

        $this->assertDatabaseHas('notification_logs', [
            'notification_channel_id' => $channel->id,
            'status' => 'sent',
        ]);
    }
}
