<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Mail\StatusPageIncidentMail;
use App\Mail\StatusPageMaintenanceMail;
use App\Mail\VerifyStatusPageSubscriptionMail;
use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\StatusPageSubscriber;
use App\Models\User;
use App\Monitoring\CheckResult;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class IncidentCommunicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_and_resolving_an_incident_creates_updates_and_emails_subscribers(): void
    {
        Mail::fake();

        $statusPage = StatusPage::factory()->create();
        $monitor = Monitor::factory()->create([
            'status' => MonitorStatus::Pending,
            'failure_threshold' => 1,
        ]);
        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        $subscriber = StatusPageSubscriber::factory()->create([
            'status_page_id' => $statusPage->id,
            'email' => 'abone@example.com',
        ]);

        $processor = app(ProcessCheckResult::class);
        $processor->handle($monitor, CheckResult::down('connection', 'Bağlantı kurulamadı.'));

        $incident = Incident::query()->sole();

        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'status' => 'investigating',
            'body' => 'Bağlantı kurulamadı.',
        ]);

        Mail::assertQueued(StatusPageIncidentMail::class, function (StatusPageIncidentMail $mail) use ($subscriber, $incident): bool {
            return $mail->hasTo($subscriber->email)
                && $mail->event === 'opened'
                && $mail->incident->id === $incident->id;
        });

        $monitor->refresh();
        $processor->handle($monitor, CheckResult::up(200, 120));

        $incident->refresh();

        $this->assertSame(IncidentStatus::Resolved, $incident->status);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'status' => 'resolved',
        ]);

        Mail::assertQueued(StatusPageIncidentMail::class, function (StatusPageIncidentMail $mail) use ($subscriber): bool {
            return $mail->hasTo($subscriber->email) && $mail->event === 'resolved';
        });
    }

    public function test_user_can_publish_an_incident_update_and_subscribers_are_notified(): void
    {
        Mail::fake();

        $statusPage = StatusPage::factory()->create();
        $monitor = Monitor::factory()->down()->create();
        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        $subscriber = StatusPageSubscriber::factory()->create([
            'status_page_id' => $statusPage->id,
            'email' => 'abone@example.com',
        ]);

        $incident = Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'status' => IncidentStatus::Open,
            'started_at' => now()->subMinutes(5),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('incidents.updates.store', $incident), [
                'status' => 'monitoring',
                'body' => 'Veritabanı bağlantıları yeniden kuruldu, izliyoruz.',
                'is_public' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'user_id' => $user->id,
            'status' => 'monitoring',
            'is_public' => true,
        ]);

        Mail::assertQueued(StatusPageIncidentMail::class, function (StatusPageIncidentMail $mail) use ($subscriber): bool {
            return $mail->hasTo($subscriber->email)
                && $mail->event === 'update'
                && $mail->update?->status->value === 'monitoring';
        });
    }

    public function test_internal_incident_updates_are_not_public_or_emailed(): void
    {
        Mail::fake();

        $monitor = Monitor::factory()->down()->create();
        $incident = Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'status' => IncidentStatus::Open,
            'started_at' => now()->subMinutes(5),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('incidents.updates.store', $incident), [
                'status' => 'identified',
                'body' => 'Kök neden: veritabanı bağlantı havuzu.',
                'is_public' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'status' => 'identified',
            'is_public' => false,
        ]);

        Mail::assertNothingQueued();
    }

    public function test_status_page_subscription_requires_email_verification_and_can_be_cancelled(): void
    {
        Mail::fake();

        $statusPage = StatusPage::factory()->create(['slug' => 'abone-test']);

        $this->post(route('status.subscribe', $statusPage->slug), [
            'email' => 'Yeni.Abne@Example.com',
        ])->assertRedirect();

        $subscriber = StatusPageSubscriber::query()->sole();

        $this->assertSame('yeni.abne@example.com', $subscriber->email);
        $this->assertNull($subscriber->verified_at);
        $this->assertNull($subscriber->unsubscribed_at);

        Mail::assertQueued(VerifyStatusPageSubscriptionMail::class, function (VerifyStatusPageSubscriptionMail $mail): bool {
            return $mail->hasTo('yeni.abne@example.com');
        });

        $this->get(route('status.subscribe.verify', $subscriber->token))
            ->assertRedirect(route('status.show', $statusPage->slug));

        $subscriber->refresh();
        $this->assertNotNull($subscriber->verified_at);

        $this->get(route('status.subscribe.unsubscribe', $subscriber->token))
            ->assertRedirect(route('status.show', $statusPage->slug));

        $subscriber->refresh();
        $this->assertNotNull($subscriber->unsubscribed_at);
    }

    public function test_maintenance_start_and_end_notifications_are_sent_once(): void
    {
        Mail::fake();

        $statusPage = StatusPage::factory()->create();
        $monitor = Monitor::factory()->up()->create();
        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        StatusPageSubscriber::factory()->create([
            'status_page_id' => $statusPage->id,
            'email' => 'abone@example.com',
        ]);

        $window = MaintenanceWindow::query()->create([
            'monitor_id' => $monitor->id,
            'title' => 'Veritabanı bakımı',
            'description' => 'Sürüm yükseltmesi yapılacak.',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
        ]);

        $this->artisan('maintenance:notify')->assertSuccessful();

        Mail::assertQueued(StatusPageMaintenanceMail::class, function (StatusPageMaintenanceMail $mail): bool {
            return $mail->hasTo('abone@example.com') && $mail->event === 'started';
        });

        $window->refresh();
        $this->assertNotNull($window->started_notified_at);

        $this->artisan('maintenance:notify')->assertSuccessful();
        Mail::assertQueued(StatusPageMaintenanceMail::class, 1);

        $window->update(['ends_at' => now()->subMinute()]);

        $this->artisan('maintenance:notify')->assertSuccessful();

        Mail::assertQueued(StatusPageMaintenanceMail::class, function (StatusPageMaintenanceMail $mail): bool {
            return $mail->hasTo('abone@example.com') && $mail->event === 'ended';
        });

        $window->refresh();
        $this->assertNotNull($window->ended_notified_at);
    }

    public function test_public_status_page_only_shows_public_incident_updates(): void
    {
        $statusPage = StatusPage::factory()->create(['slug' => 'guncelleme-test']);
        $monitor = Monitor::factory()->down()->create();
        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        $incident = Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'status' => IncidentStatus::Open,
            'started_at' => now()->subHour(),
        ]);

        $incident->updates()->create([
            'status' => 'investigating',
            'body' => 'Herkese açık ilk güncelleme.',
            'is_public' => true,
        ]);

        $incident->updates()->create([
            'status' => 'identified',
            'body' => 'Sadece ekip için kök neden notu.',
            'is_public' => false,
        ]);

        $this->get(route('status.show', $statusPage->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Status/Show')
                ->has('incidents.0.updates', 1)
                ->where('incidents.0.updates.0.body', 'Herkese açık ilk güncelleme.')
                ->has('maintenanceWindows')
            );
    }
}
