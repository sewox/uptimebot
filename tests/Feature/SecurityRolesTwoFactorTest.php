<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityRolesTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_is_read_only_but_can_manage_own_profile(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $project = Project::factory()->create();

        $this->actingAs($viewer)->get(route('dashboard'))->assertOk();

        $this->actingAs($viewer)->post(route('monitors.store'), [
            'project_id' => $project->id,
            'name' => 'Blocked',
            'type' => 'http',
            'url' => 'https://example.com',
            'method' => 'GET',
            'expected_status_code' => 200,
            'interval_seconds' => 300,
            'timeout_seconds' => 10,
            'failure_threshold' => 2,
            'recovery_threshold' => 1,
            'is_active' => true,
            'notification_channels' => [],
            'tags' => '',
        ])->assertForbidden();

        $this->actingAs($viewer)->patch(route('profile.update'), [
            'name' => 'Viewer Name',
            'email' => $viewer->email,
        ])->assertRedirect();

        $this->assertSame('Viewer Name', $viewer->refresh()->name);
    }

    public function test_role_syncs_legacy_is_admin_flag(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->assertTrue($user->is_admin);
        $this->assertTrue($user->isAdmin());

        $user->forceFill(['role' => 'member'])->save();

        $this->assertFalse($user->refresh()->is_admin);
        $this->assertFalse($user->isAdmin());
    }

    public function test_admin_can_change_team_member_role(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($admin)->patch(route('team.update', $member), [
            'role' => 'viewer',
        ])->assertRedirect();

        $this->assertSame('viewer', $member->refresh()->role);
    }

    public function test_two_factor_enable_confirm_and_disable_flow(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.two-factor.store'))
            ->assertRedirect()
            ->assertSessionHas('two_factor_secret');

        $secret = session('two_factor_secret');
        $this->assertNotEmpty($secret);

        $this->actingAs($user)
            ->post(route('profile.two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->actingAs($user)
            ->post(route('profile.two-factor.confirm'), ['code' => Totp::code($secret)])
            ->assertRedirect()
            ->assertSessionHas('two_factor_recovery_codes');

        $user->refresh();
        $this->assertTrue($user->hasEnabledTwoFactor());
        $this->assertCount(8, $user->two_factor_recovery_codes);

        $this->actingAs($user)
            ->post(route('profile.two-factor.disable'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->post(route('profile.two-factor.disable'), ['password' => 'password'])
            ->assertRedirect();

        $this->assertFalse($user->refresh()->hasEnabledTwoFactor());
    }

    public function test_login_challenges_enabled_two_factor_users(): void
    {
        $user = User::factory()->create();
        $secret = Totp::generateSecret();
        $codes = null;

        $user->forceFill(['two_factor_secret' => $secret])->save();
        $codes = $user->confirmTwoFactor(Totp::code($secret));

        $this->assertNotNull($codes);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->get(route('dashboard'))
            ->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->post(route('two-factor.verify'), ['code' => Totp::code($secret)])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_recovery_code_logs_in_once(): void
    {
        $user = User::factory()->create();
        $secret = Totp::generateSecret();

        $user->forceFill(['two_factor_secret' => $secret])->save();
        $codes = $user->confirmTwoFactor(Totp::code($secret));

        $this->assertNotNull($codes);
        $this->assertTrue($user->verifyTwoFactorCode($codes[0]));
        $this->assertFalse($user->refresh()->verifyTwoFactorCode($codes[0]));
    }
}
