<?php

namespace Tests\Feature;

use App\Models\StatusPage;
use App\Models\User;
use App\Support\DnsTxtLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomDomainTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, string>  $records
     */
    private function fakeDns(array $records): void
    {
        app()->instance(DnsTxtLookup::class, new class($records) extends DnsTxtLookup
        {
            /**
             * @param  array<int, string>  $records
             */
            public function __construct(private readonly array $records) {}

            public function txt(string $host): array
            {
                return $this->records;
            }
        });
    }

    public function test_verified_custom_domain_serves_page_at_root(): void
    {
        StatusPage::factory()->create([
            'slug' => 'acme',
            'is_published' => true,
            'custom_domain' => 'status.example.com',
            'custom_domain_verified_at' => now(),
        ]);

        $this->get('http://status.example.com/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Status/Show')
                ->where('statusPage.slug', 'acme')
            );
    }

    public function test_unverified_custom_domain_falls_through_to_normal_routing(): void
    {
        StatusPage::factory()->create([
            'slug' => 'acme',
            'is_published' => true,
            'custom_domain' => 'status.example.com',
            'custom_domain_verified_at' => null,
        ]);

        $this->get('http://status.example.com/')
            ->assertRedirect(route('login'));
    }

    public function test_domain_verification_succeeds_with_matching_txt_record(): void
    {
        $admin = User::factory()->admin()->create();
        $page = StatusPage::factory()->create([
            'custom_domain' => 'status.example.com',
            'custom_domain_token' => 'token-123',
        ]);
        $this->fakeDns(['token-123']);

        $this->actingAs($admin)
            ->post(route('status-pages.verify-domain', $page))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($page->refresh()->custom_domain_verified_at);
    }

    public function test_domain_verification_fails_without_matching_txt_record(): void
    {
        $admin = User::factory()->admin()->create();
        $page = StatusPage::factory()->create([
            'custom_domain' => 'status.example.com',
            'custom_domain_token' => 'token-123',
        ]);
        $this->fakeDns(['other-token']);

        $this->actingAs($admin)
            ->post(route('status-pages.verify-domain', $page))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($page->refresh()->custom_domain_verified_at);
    }

    public function test_changing_custom_domain_resets_token_and_verification(): void
    {
        $admin = User::factory()->admin()->create();
        $page = StatusPage::factory()->create([
            'custom_domain' => 'old.example.com',
            'custom_domain_token' => 'old-token',
            'custom_domain_verified_at' => now(),
        ]);

        $this->actingAs($admin)->put(route('status-pages.update', $page), [
            'name' => $page->name,
            'slug' => $page->slug,
            'headline' => $page->headline,
            'description' => $page->description,
            'accent_color' => $page->accent_color,
            'is_published' => true,
            'visibility' => 'public',
            'custom_domain' => 'new.example.com',
            'monitors' => [],
        ])->assertRedirect(route('status-pages.index'));

        $page->refresh();

        $this->assertSame('new.example.com', $page->custom_domain);
        $this->assertNotSame('old-token', $page->custom_domain_token);
        $this->assertNotNull($page->custom_domain_token);
        $this->assertNull($page->custom_domain_verified_at);
    }
}
