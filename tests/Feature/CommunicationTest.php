<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CommunicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_communication_page_can_be_rendered_for_admins(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get(route('communication.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Communication/Index')
                ->has('stats')
                ->where('stats.open_incidents', 0)
                ->has('openIncidents')
                ->has('statusPages')
                ->has('notificationChannels')
                ->has('maintenanceWindows')
            );
    }

    public function test_guests_cannot_view_the_communication_page(): void
    {
        $this->get(route('communication.index'))
            ->assertRedirect(route('login'));
    }
}
