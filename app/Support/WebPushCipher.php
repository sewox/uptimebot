<?php

namespace App\Support;

use RuntimeException;

/**
 * RFC 8291 (aes128gcm content encoding) payload encryption.
 */
final class WebPushCipher
{
    /**
     * @param  array{salt?: string, server_private_key?: mixed}  $options  Raw salt bytes and ephemeral EC private key (mainly for tests).
     */
    public static function encrypt(string $payload, string $receiverPublicKeyBase64Url, string $authBase64Url, array $options = []): string
    {
        $receiverPublic = self::base64UrlDecode($receiverPublicKeyBase64Url);
        $authSecret = self::base64UrlDecode($authBase64Url);
        $salt = $options['salt'] ?? random_bytes(16);

        $serverPrivate = $options['server_private_key']
            ?? openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);

        if ($serverPrivate === false) {
            throw new RuntimeException('Could not create ephemeral EC key.');
        }

        $serverPublic = self::publicPoint($serverPrivate);

        $receiverPublicPem = self::publicKeyPem($receiverPublic);
        $sharedSecret = openssl_pkey_derive($receiverPublicPem, $serverPrivate);

        if ($sharedSecret === false) {
            throw new RuntimeException('ECDH derivation failed.');
        }

        $context = "WebPush: info\0".$receiverPublic.$serverPublic;
        $ikm = self::hkdf($sharedSecret, $authSecret, $context, 32);

        $cek = self::hkdf($ikm, $salt, "Content-Encoding: aes128gcm\0", 16);
        $nonce = self::hkdf($ikm, $salt, "Content-Encoding: nonce\0", 12);

        $tag = '';
        $ciphertext = openssl_encrypt($payload."\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        if ($ciphertext === false) {
            throw new RuntimeException('Payload encryption failed.');
        }

        return $salt.pack('N', 4096).$serverPublic.$ciphertext.$tag;
    }

    public static function publicPoint(mixed $privateKey): string
    {
        $details = openssl_pkey_get_details($privateKey);

        if ($details === false || ! isset($details['ec']['x'], $details['ec']['y'])) {
            throw new RuntimeException('Could not read EC public point.');
        }

        return "\x04".str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT).str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    public static function publicKeyPem(string $rawPoint): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$rawPoint;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $padded = strtr($data, '-_', '+/');
        $remainder = strlen($padded) % 4;

        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);

        if ($decoded === false) {
            throw new RuntimeException('Invalid base64url data.');
        }

        return $decoded;
    }

    private static function hkdf(string $ikm, string $salt, string $info, int $length): string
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
}
