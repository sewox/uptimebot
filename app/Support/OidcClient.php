<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class OidcClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.oidc.issuer'))
            && filled(config('services.oidc.client_id'))
            && filled(config('services.oidc.client_secret'));
    }

    public function authorizationUrl(string $state, string $nonce, string $redirectUri): string
    {
        $discovery = $this->discovery();
        $endpoint = $discovery['authorization_endpoint'] ?? throw new RuntimeException('OIDC discovery missing authorization_endpoint.');

        return $endpoint.'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.oidc.client_id'),
            'redirect_uri' => $redirectUri,
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
        ]);
    }

    /**
     * @return array<string, mixed> Token endpoint response.
     */
    public function exchangeCode(string $code, string $redirectUri): array
    {
        $tokenEndpoint = $this->discovery()['token_endpoint'] ?? throw new RuntimeException('OIDC discovery missing token_endpoint.');

        return Http::timeout(10)
            ->asForm()
            ->post($tokenEndpoint, [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'client_id' => config('services.oidc.client_id'),
                'client_secret' => config('services.oidc.client_secret'),
            ])
            ->throw()
            ->json();
    }

    /**
     * Verify an ID token (RS256 via JWKS) and return its claims.
     *
     * @return array<string, mixed>
     */
    public function verifyIdToken(string $idToken, ?string $expectedNonce = null): array
    {
        $parts = explode('.', $idToken);

        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed ID token.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $header = json_decode(WebPushCipher::base64UrlDecode($encodedHeader), true);
        $claims = json_decode(WebPushCipher::base64UrlDecode($encodedPayload), true);

        if (! is_array($header) || ! is_array($claims)) {
            throw new RuntimeException('Malformed ID token.');
        }

        if (($header['alg'] ?? null) !== 'RS256') {
            throw new RuntimeException('Unsupported ID token algorithm.');
        }

        $key = $this->jwksKey((string) ($header['kid'] ?? ''));
        $publicKey = $this->publicKeyFromJwk($key);
        $signature = WebPushCipher::base64UrlDecode($encodedSignature);

        if (openssl_verify($encodedHeader.'.'.$encodedPayload, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('ID token signature verification failed.');
        }

        $issuer = rtrim((string) config('services.oidc.issuer'), '/');

        if (($claims['iss'] ?? null) !== $issuer) {
            throw new RuntimeException('ID token issuer mismatch.');
        }

        $audience = $claims['aud'] ?? null;
        $audiences = is_array($audience) ? $audience : [$audience];

        if (! in_array(config('services.oidc.client_id'), $audiences, true)) {
            throw new RuntimeException('ID token audience mismatch.');
        }

        if (! isset($claims['exp']) || (int) $claims['exp'] <= time()) {
            throw new RuntimeException('ID token expired.');
        }

        if ($expectedNonce !== null && ($claims['nonce'] ?? null) !== $expectedNonce) {
            throw new RuntimeException('ID token nonce mismatch.');
        }

        return $claims;
    }

    /**
     * @return array<string, mixed>
     */
    private function discovery(): array
    {
        $issuer = rtrim((string) config('services.oidc.issuer'), '/');

        return Cache::remember('oidc:discovery', 3600, fn (): array => Http::timeout(10)
            ->get($issuer.'/.well-known/openid-configuration')
            ->throw()
            ->json());
    }

    /**
     * @return array<string, mixed>
     */
    private function jwksKey(string $kid): array
    {
        $jwks = Cache::remember('oidc:jwks', 3600, function (): array {
            $jwksUri = $this->discovery()['jwks_uri'] ?? throw new RuntimeException('OIDC discovery missing jwks_uri.');

            return Http::timeout(10)->get($jwksUri)->throw()->json();
        });

        foreach ((array) ($jwks['keys'] ?? []) as $key) {
            if (($key['kid'] ?? null) === $kid) {
                return $key;
            }
        }

        // Keys may have rotated: refresh once and retry.
        Cache::forget('oidc:jwks');
        $jwks = Cache::remember('oidc:jwks', 3600, function (): array {
            $jwksUri = $this->discovery()['jwks_uri'] ?? throw new RuntimeException('OIDC discovery missing jwks_uri.');

            return Http::timeout(10)->get($jwksUri)->throw()->json();
        });

        foreach ((array) ($jwks['keys'] ?? []) as $key) {
            if (($key['kid'] ?? null) === $kid) {
                return $key;
            }
        }

        throw new RuntimeException('OIDC signing key not found.');
    }

    /**
     * @param  array<string, mixed>  $jwk
     */
    private function publicKeyFromJwk(array $jwk): mixed
    {
        if (! empty($jwk['x5c'][0])) {
            $pem = "-----BEGIN CERTIFICATE-----\n".chunk_split((string) $jwk['x5c'][0], 64, "\n")."-----END CERTIFICATE-----\n";
            $key = openssl_pkey_get_public($pem);

            if ($key !== false) {
                return $key;
            }
        }

        $modulus = WebPushCipher::base64UrlDecode((string) $jwk['n']);
        $exponent = WebPushCipher::base64UrlDecode((string) $jwk['e']);
        $rsaPublicKey = $this->derSequence($this->derInteger($modulus).$this->derInteger($exponent));
        $algorithm = $this->derSequence("\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");
        $bitString = "\x03".$this->derLength(strlen($rsaPublicKey) + 1)."\x00".$rsaPublicKey;
        $spki = $this->derSequence($algorithm.$bitString);
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki), 64, "\n")."-----END PUBLIC KEY-----\n";
        $key = openssl_pkey_get_public($pem);

        if ($key === false) {
            throw new RuntimeException('Invalid OIDC signing key.');
        }

        return $key;
    }

    private function derSequence(string $content): string
    {
        return "\x30".$this->derLength(strlen($content)).$content;
    }

    private function derInteger(string $bytes): string
    {
        $bytes = ltrim($bytes, "\0");

        if ($bytes === '') {
            $bytes = "\0";
        }

        if (ord($bytes[0]) & 0x80) {
            $bytes = "\0".$bytes;
        }

        return "\x02".$this->derLength(strlen($bytes)).$bytes;
    }

    private function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $encoded = '';

        while ($length > 0) {
            $encoded = chr($length & 0xFF).$encoded;
            $length >>= 8;
        }

        return chr(0x80 | strlen($encoded)).$encoded;
    }
}
