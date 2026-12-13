<?php

namespace App\Support;

use RuntimeException;

/**
 * VAPID (RFC 8292) ES256 JWT signing with a P-256 keypair.
 * Keys are configured as raw base64url values (see `vapid:generate`).
 */
final class VapidSigner
{
    public function __construct(
        private readonly string $privateKey,
        private readonly string $subject,
    ) {}

    public static function configured(): ?self
    {
        $private = (string) (config('services.vapid.private_key') ?? '');

        if ($private === '') {
            return null;
        }

        return new self($private, (string) config('services.vapid.subject', 'mailto:hello@example.com'));
    }

    public function publicKeyBase64Url(): string
    {
        return WebPushCipher::base64UrlEncode(WebPushCipher::publicPoint($this->privateKeyHandle()));
    }

    public function authorizationHeader(string $audience): string
    {
        $jwt = $this->jwt($audience);

        return 'vapid t='.$jwt.', k='.$this->publicKeyBase64Url();
    }

    public function jwt(string $audience, ?int $expiresAt = null): string
    {
        $header = WebPushCipher::base64UrlEncode(json_encode([
            'typ' => 'JWT',
            'alg' => 'ES256',
        ]));

        $payload = WebPushCipher::base64UrlEncode(json_encode([
            'aud' => $audience,
            'exp' => $expiresAt ?? (time() + 12 * 3600),
            'sub' => $this->subject,
        ]));

        $signingInput = $header.'.'.$payload;
        $signature = '';

        if (! openssl_sign($signingInput, $signature, $this->privateKeyHandle(), OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('VAPID signing failed.');
        }

        return $signingInput.'.'.WebPushCipher::base64UrlEncode($this->derToRaw($signature));
    }

    private function privateKeyHandle(): mixed
    {
        if (str_contains($this->privateKey, 'BEGIN')) {
            $key = openssl_pkey_get_private($this->privateKey);

            if ($key === false) {
                throw new RuntimeException('Invalid VAPID private key PEM.');
            }

            return $key;
        }

        $scalar = WebPushCipher::base64UrlDecode($this->privateKey);

        if (strlen($scalar) > 32) {
            throw new RuntimeException('Invalid VAPID private key length.');
        }

        $scalar = str_pad($scalar, 32, "\0", STR_PAD_LEFT);

        // ECPrivateKey ::= SEQUENCE { version, privateKey OCTET STRING, [0] parameters OID }
        // The optional public-key field is omitted; OpenSSL derives it.
        $der = "\x30\x31\x02\x01\x01\x04\x20".$scalar."\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
        $pem = "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END EC PRIVATE KEY-----\n";
        $key = openssl_pkey_get_private($pem);

        if ($key === false) {
            throw new RuntimeException('Invalid VAPID private key.');
        }

        return $key;
    }

    private function derToRaw(string $der): string
    {
        $offset = 0;
        $readLength = function () use (&$offset, $der): int {
            $length = ord($der[$offset++]);

            if ($length & 0x80) {
                $bytes = $length & 0x7F;
                $length = 0;

                for ($i = 0; $i < $bytes; $i++) {
                    $length = ($length << 8) | ord($der[$offset++]);
                }
            }

            return $length;
        };

        if (ord($der[$offset++]) !== 0x30) {
            throw new RuntimeException('Invalid ECDSA signature.');
        }

        $readLength();

        $raw = '';

        for ($part = 0; $part < 2; $part++) {
            if (ord($der[$offset++]) !== 0x02) {
                throw new RuntimeException('Invalid ECDSA signature.');
            }

            $length = $readLength();
            $value = substr($der, $offset, $length);
            $offset += $length;
            $raw .= str_pad($value, 32, "\0", STR_PAD_LEFT);
        }

        return strlen($raw) === 64 ? $raw : str_pad(substr($raw, -64), 64, "\0", STR_PAD_LEFT);
    }
}
