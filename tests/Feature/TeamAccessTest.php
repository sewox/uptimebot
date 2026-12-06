<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeamAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_members_cannot_access_team_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('team.index'))->assertForbidden();
    }

    public function test_admins_can_view_team_management(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create();

        $this->actingAs($admin)
            ->get(route('team.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Team/Index')
                ->has('users', 2)
                ->where('adminCount', 1)
            );
    }

    public function test_admins_can_create_a_verified_user(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('team.store'), [
            'name' => 'Ayşe Yılmaz',
            'email' => 'ayse@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_admin' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $user = User::query()->where('email', 'ayse@example.com')->sole();

        $this->assertTrue($user->is_admin);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(password_verify('password123', $user->password));
    }

    public function test_last_admin_cannot_be_demoted_or_deleted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('team.update', $admin), ['is_admin' => false])
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete(route('team.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_admin);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_own_account_from_team_page(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('team.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_team_creation_requires_unique_email_and_matching_password(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'mevcut@example.com']);

        $response = $this->actingAs($admin)->post(route('team.store'), [
            'name' => 'Yeni Kullanıcı',
            'email' => 'mevcut@example.com',
            'password' => 'password123',
            'password_confirmation' => 'farkli-parola',
            'is_admin' => false,
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
    }
}
