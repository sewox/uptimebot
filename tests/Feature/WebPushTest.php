<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\PushSubscription;
use App\Models\User;
use App\Monitoring\AlertNotifier;
use App\Support\VapidSigner;
use App\Support\WebPushCipher;
use App\Support\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{private: string, public_point: string, auth: string}
     */
    private function receiverKeypair(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $details = openssl_pkey_get_details($key);

        return [
            'private' => $details['ec']['d'],
            'public_point' => WebPushCipher::publicPoint($key),
            'auth' => random_bytes(16),
        ];
    }

    private function hkdf(string $ikm, string $salt, string $info, int $length): string
    {
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $output = '';
        $block = '';

        for ($i = 1; strlen($output) < $length; $i++) {
            $block = hash_hmac('sha256', $block.$info.chr($i), $prk, true);
            $output .= $block;
        }

        return substr($output, 0, $length);
    }

    public function test_aes128gcm_encryption_roundtrips_to_receiver(): void
    {
        $receiver = $this->receiverKeypair();
        $serverKey = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $salt = str_repeat("\x01", 16);
        $payload = '{"title":"Test","body":"Merhaba"}';

        $body = WebPushCipher::encrypt(
            $payload,
            WebPushCipher::base64UrlEncode($receiver['public_point']),
            WebPushCipher::base64UrlEncode($receiver['auth']),
            ['salt' => $salt, 'server_private_key' => $serverKey],
        );

        $bodySalt = substr($body, 0, 16);
        $asPublic = substr($body, 20, 65);
        $ciphertextWithTag = substr($body, 85);
        $tag = substr($ciphertextWithTag, -16);
        $ciphertext = substr($ciphertextWithTag, 0, -16);

        $receiverKey = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        // Rebuild receiver private key object from scalar via a marshalled key is complex;
        // instead derive through a freshly generated keypair whose details we control above.
        $shared = openssl_pkey_derive(WebPushCipher::publicKeyPem($asPublic), $this->receiverPrivate($receiver['private']), 32);
        $this->assertNotFalse($shared);

        $context = "WebPush: info\0".$receiver['public_point'].$asPublic;
        $ikm = $this->hkdf($shared, $receiver['auth'], $context, 32);
        $cek = $this->hkdf($ikm, $bodySalt, "Content-Encoding: aes128gcm\0", 16);
        $nonce = $this->hkdf($ikm, $bodySalt, "Content-Encoding: nonce\0", 12);

        $decrypted = openssl_decrypt($ciphertext, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        $this->assertSame($payload."\x02", $decrypted);
        unset($receiverKey);
    }

    private function receiverPrivate(string $scalarRaw): mixed
    {
        $scalarRaw = str_pad($scalarRaw, 32, "\0", STR_PAD_LEFT);
        $der = "\x30\x31\x02\x01\x01\x04\x20".$scalarRaw."\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
        $pem = "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END EC PRIVATE KEY-----\n";
        $key = openssl_pkey_get_private($pem);
        $this->assertNotFalse($key);

        return $key;
    }

    public function test_vapid_jwt_structure_and_signature_length(): void
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $details = openssl_pkey_get_details($key);
        $signer = new VapidSigner(WebPushCipher::base64UrlEncode($details['ec']['d']), 'mailto:test@example.com');

        $jwt = $signer->jwt('https://push.example.com');
        $parts = explode('.', $jwt);

        $this->assertCount(3, $parts);

        $payload = json_decode(WebPushCipher::base64UrlDecode($parts[1]), true);
        $this->assertSame('https://push.example.com', $payload['aud']);
        $this->assertSame('mailto:test@example.com', $payload['sub']);
        $this->assertGreaterThan(time(), $payload['exp']);
        $this->assertSame(64, strlen(WebPushCipher::base64UrlDecode($parts[2])));

        $public = WebPushCipher::base64UrlDecode($signer->publicKeyBase64Url());
        $this->assertSame(65, strlen($public));
        $this->assertSame("\x04", $public[0]);
    }

    public function test_sender_posts_encrypted_payload_with_vapid_headers(): void
    {
        $this->configureVapid();

        $receiver = $this->receiverKeypair();
        $subscription = PushSubscription::factory()->create([
            'endpoint' => 'https://push.example.com/sub/1',
            'p256dh' => WebPushCipher::base64UrlEncode($receiver['public_point']),
            'auth' => WebPushCipher::base64UrlEncode($receiver['auth']),
        ]);

        Http::fake(['https://push.example.com/*' => Http::response('', 201)]);

        $sent = app(WebPushSender::class)->send($subscription, 'Kesinti başladı', 'Body text', '/incidents/1');

        $this->assertTrue($sent);
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->header('Authorization')[0] ?? '', 'vapid t=')
            && ($request->header('Content-Encoding')[0] ?? '') === 'aes128gcm'
            && strlen($request->body()) > 100);
    }

    public function test_sender_deletes_subscription_on_gone_response(): void
    {
        $this->configureVapid();

        $receiver = $this->receiverKeypair();
        $subscription = PushSubscription::factory()->create([
            'endpoint' => 'https://push.example.com/gone',
            'p256dh' => WebPushCipher::base64UrlEncode($receiver['public_point']),
            'auth' => WebPushCipher::base64UrlEncode($receiver['auth']),
        ]);

        Http::fake(['https://push.example.com/*' => Http::response('', 410)]);

        $sent = app(WebPushSender::class)->send($subscription, 'Title', 'Body');

        $this->assertFalse($sent);
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $subscription->id]);
    }

    public function test_incident_open_pushes_to_assignee_subscription(): void
    {
        $this->configureVapid();

        $assignee = User::factory()->create();
        $receiver = $this->receiverKeypair();
        PushSubscription::factory()->create([
            'user_id' => $assignee->id,
            'endpoint' => 'https://push.example.com/assignee',
            'p256dh' => WebPushCipher::base64UrlEncode($receiver['public_point']),
            'auth' => WebPushCipher::base64UrlEncode($receiver['auth']),
        ]);
        PushSubscription::factory()->create([
            'endpoint' => 'https://push.example.com/other',
        ]);

        Http::fake(['https://push.example.com/assignee' => Http::response('', 201)]);

        $incident = Incident::factory()->create([
            'assigned_to' => $assignee->id,
            'started_at' => now(),
            'resolved_at' => null,
        ]);

        app(AlertNotifier::class)->incidentOpened($incident);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://push.example.com/assignee');
        Http::assertNotSent(fn (Request $request): bool => $request->url() === 'https://push.example.com/other');
    }

    public function test_user_can_store_push_subscription(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('profile.push.store'), [
            'endpoint' => 'https://push.example.com/mine',
            'keys' => ['p256dh' => 'BDtest', 'auth' => 'auth-secret'],
        ])->assertCreated();

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint' => 'https://push.example.com/mine',
        ]);
    }

    private function configureVapid(): void
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $details = openssl_pkey_get_details($key);

        config([
            'services.vapid.subject' => 'mailto:test@example.com',
            'services.vapid.public_key' => WebPushCipher::base64UrlEncode(WebPushCipher::publicPoint($key)),
            'services.vapid.private_key' => WebPushCipher::base64UrlEncode($details['ec']['d']),
        ]);
    }
}
