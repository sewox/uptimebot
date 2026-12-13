<?php

namespace App\Support;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Http;
use Throwable;

final class WebPushSender
{
    public function send(PushSubscription $subscription, string $title, string $body, string $url = '/'): bool
    {
        $signer = VapidSigner::configured();

        if ($signer === null) {
            return false;
        }

        try {
            $payload = json_encode([
                'title' => $title,
                'body' => $body,
                'url' => $url,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $encrypted = WebPushCipher::encrypt($payload, $subscription->p256dh, $subscription->auth);
            $endpointParts = parse_url($subscription->endpoint);
            $origin = ($endpointParts['scheme'] ?? 'https').'://'.($endpointParts['host'] ?? '')
                .(isset($endpointParts['port']) ? ':'.$endpointParts['port'] : '');

            $response = Http::timeout(10)
                ->withBody($encrypted, 'application/octet-stream')
                ->withHeaders([
                    'Authorization' => $signer->authorizationHeader(is_string($origin) ? $origin : $subscription->endpoint),
                    'Crypto-Key' => 'p256ecdsa='.$signer->publicKeyBase64Url(),
                    'Content-Encoding' => 'aes128gcm',
                    'TTL' => '3600',
                    'Urgency' => 'normal',
                ])
                ->post($subscription->endpoint);
        } catch (Throwable) {
            return false;
        }

        if ($response->status() === 404 || $response->status() === 410) {
            $subscription->delete();

            return false;
        }

        return $response->successful();
    }
}
