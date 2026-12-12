<?php

namespace Tests\Feature;

use App\Mail\IncidentAlertMail;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\User;
use App\Monitoring\AlertNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class IncidentAckRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_acknowledge_incident_with_snooze(): void
    {
        $user = User::factory()->create();
        $incident = Incident::factory()->create([
            'started_at' => now()->subHour(),
            'resolved_at' => null,
        ]);

        $this->actingAs($user)->post(route('incidents.acknowledge', $incident), [
            'snooze_minutes' => 60,
        ])->assertRedirect();

        $incident->refresh();

        $this->assertTrue($incident->isAcknowledged());
        $this->assertSame($user->id, $incident->acknowledged_by);
        $this->assertTrue($incident->snoozed_until->isFuture());
    }

    public function test_acknowledge_rejects_invalid_snooze_values(): void
    {
        $incident = Incident::factory()->create(['resolved_at' => null]);

        $this->actingAs(User::factory()->create())
            ->post(route('incidents.acknowledge', $incident), ['snooze_minutes' => 7])
            ->assertSessionHasErrors('snooze_minutes');
    }

    public function test_incident_can_be_assigned_and_unassigned(): void
    {
        $assignee = User::factory()->create();
        $incident = Incident::factory()->create(['resolved_at' => null]);

        $this->actingAs($assignee)->post(route('incidents.assign', $incident), [
            'user_id' => $assignee->id,
        ])->assertRedirect();

        $this->assertSame($assignee->id, $incident->refresh()->assigned_to);

        $this->actingAs($assignee)->post(route('incidents.assign', $incident), [
            'user_id' => null,
        ])->assertRedirect();

        $this->assertNull($incident->refresh()->assigned_to);
    }

    public function test_reminder_is_sent_for_stale_unacknowledged_incident_only_once_per_interval(): void
    {
        Mail::fake();
        config(['uptime.incident_reminder_minutes' => 60]);

        $channel = NotificationChannel::factory()->email()->create();
        $monitor = Monitor::factory()->up()->create();
        $monitor->notificationChannels()->attach($channel);
        $incident = Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'started_at' => now()->subHours(3),
            'resolved_at' => null,
        ]);

        Artisan::call('incidents:remind');

        Mail::assertSent(IncidentAlertMail::class, fn (IncidentAlertMail $mail): bool => $mail->event === 'incident_reminder');
        $this->assertNotNull($incident->refresh()->last_reminded_at);

        Artisan::call('incidents:remind');

        Mail::assertSent(IncidentAlertMail::class, 1);
    }

    public function test_acknowledged_incident_is_not_reminded_until_snooze_expires(): void
    {
        Mail::fake();
        config(['uptime.incident_reminder_minutes' => 60]);

        $channel = NotificationChannel::factory()->email()->create();
        $monitor = Monitor::factory()->up()->create();
        $monitor->notificationChannels()->attach($channel);

        $acknowledged = Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'started_at' => now()->subHours(3),
            'resolved_at' => null,
            'acknowledged_at' => now()->subHours(2),
        ]);
        $snoozed = Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'started_at' => now()->subHours(3),
            'resolved_at' => null,
            'acknowledged_at' => now()->subHours(2),
            'snoozed_until' => now()->subMinutes(5),
        ]);

        Artisan::call('incidents:remind');

        Mail::assertSent(IncidentAlertMail::class, 1);
        $this->assertNull($acknowledged->refresh()->last_reminded_at);
        $this->assertNotNull($snoozed->refresh()->last_reminded_at);
    }

    public function test_teams_test_notification_posts_message_card(): void
    {
        Http::fake([
            'example.com/*' => Http::response(['ok' => true]),
        ]);

        $channel = NotificationChannel::factory()->teams()->create();

        app(AlertNotifier::class)->sendTest($channel);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://example.com/teams/test'
            && $request['@type'] === 'MessageCard'
            && str_contains((string) $request['text'], 'test bildirimi'));
    }

    public function test_pushover_test_notification_posts_token_and_user(): void
    {
        Http::fake([
            'api.pushover.net/*' => Http::response(['status' => 1]),
        ]);

        $channel = NotificationChannel::factory()->pushover()->create();

        app(AlertNotifier::class)->sendTest($channel);

        Http::assertSent(fn (Request $request): bool => $request['token'] === 'app-token'
            && $request['user'] === 'user-key'
            && str_contains((string) $request['message'], 'test bildirimi'));
    }
}
