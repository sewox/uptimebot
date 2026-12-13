<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\WebPushCipher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OidcSsoTest extends TestCase
{
    use RefreshDatabase;

    private mixed $signingKey;

    private string $kid = 'test-key-1';

    private ?string $flowNonce = null;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.oidc.issuer' => 'https://idp.example.com',
            'services.oidc.client_id' => 'test-client',
            'services.oidc.client_secret' => 'test-secret',
            'services.oidc.redirect_uri' => null,
        ]);

        $this->signingKey = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048,
        ]);

        $details = openssl_pkey_get_details($this->signingKey);

        Http::fake([
            'idp.example.com/.well-known/openid-configuration*' => Http::response([
                'issuer' => 'https://idp.example.com',
                'authorization_endpoint' => 'https://idp.example.com/authorize',
                'token_endpoint' => 'https://idp.example.com/token',
                'jwks_uri' => 'https://idp.example.com/jwks',
            ]),
            'idp.example.com/jwks*' => Http::response([
                'keys' => [[
                    'kty' => 'RSA',
                    'kid' => $this->kid,
                    'use' => 'sig',
                    'alg' => 'RS256',
                    'n' => WebPushCipher::base64UrlEncode($details['rsa']['n']),
                    'e' => WebPushCipher::base64UrlEncode($details['rsa']['e']),
                ]],
            ]),
            'idp.example.com/token*' => function () {
                $jwt = $this->signJwt([
                    'iss' => 'https://idp.example.com',
                    'aud' => 'test-client',
                    'sub' => 'user-42',
                    'exp' => now()->addHour()->timestamp,
                    'iat' => now()->timestamp,
                    'nonce' => $this->flowNonce,
                    'email' => ' SSO.User@Example.com ',
                    'email_verified' => true,
                    'name' => 'SSO User',
                ]);

                return Http::response([
                    'access_token' => 'access-token',
                    'id_token' => $jwt,
                    'token_type' => 'Bearer',
                ]);
            },
        ]);
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function signJwt(array $claims, ?string $kid = null): string
    {
        $header = WebPushCipher::base64UrlEncode(json_encode([
            'alg' => 'RS256',
            'kid' => $kid ?? $this->kid,
            'typ' => 'JWT',
        ]));
        $payload = WebPushCipher::base64UrlEncode(json_encode($claims));
        $input = $header.'.'.$payload;
        $signature = '';
        openssl_sign($input, $signature, $this->signingKey, OPENSSL_ALGO_SHA256);

        return $input.'.'.WebPushCipher::base64UrlEncode($signature);
    }

    public function test_oidc_login_creates_and_authenticates_user(): void
    {
        $this->get(route('oidc.redirect'))
            ->assertRedirect()
            ->assertRedirectContains('https://idp.example.com/authorize');

        $this->flowNonce = session('oidc_nonce');

        $this->get(route('oidc.callback', [
            'code' => 'auth-code',
            'state' => $this->stateFromSession(),
        ]))->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();

        $user = User::query()->where('email', 'sso.user@example.com')->sole();
        $this->assertSame('SSO User', $user->name);
        $this->assertSame('https://idp.example.com|user-42', $user->oidc_subject);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_oidc_login_links_existing_verified_email_user(): void
    {
        $existing = User::factory()->admin()->create(['email' => 'sso.user@example.com']);

        $this->get(route('oidc.redirect'))->assertRedirect();
        $this->flowNonce = session('oidc_nonce');
        $state = session('oidc_state');

        $this->get(route('oidc.callback', ['code' => 'auth-code', 'state' => $state]))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame('https://idp.example.com|user-42', $existing->refresh()->oidc_subject);
        $this->assertSame(1, User::query()->where('email', 'sso.user@example.com')->count());
    }

    public function test_oidc_callback_rejects_bad_state(): void
    {
        $this->get(route('oidc.redirect'))->assertRedirect();

        $this->get(route('oidc.callback', ['code' => 'auth-code', 'state' => 'bogus']))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_oidc_callback_is_404_when_not_configured(): void
    {
        config(['services.oidc.client_id' => null]);

        $this->get(route('oidc.redirect'))->assertNotFound();
    }

    private function stateFromSession(): string
    {
        return (string) session('oidc_state');
    }
}
