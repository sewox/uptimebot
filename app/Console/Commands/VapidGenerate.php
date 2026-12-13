<?php

namespace App\Console\Commands;

use App\Support\WebPushCipher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('vapid:generate')]
#[Description('Web Push icin yeni VAPID anahtar cifti uretir ve .env satirlarini yazar')]
class VapidGenerate extends Command
{
    public function handle(): int
    {
        $key = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);

        if ($key === false) {
            throw new RuntimeException('EC key generation failed.');
        }

        $details = openssl_pkey_get_details($key);

        if ($details === false || ! isset($details['ec']['d'])) {
            throw new RuntimeException('EC key details unavailable.');
        }

        $public = WebPushCipher::base64UrlEncode(WebPushCipher::publicPoint($key));
        $private = WebPushCipher::base64UrlEncode($details['ec']['d']);

        $this->info('VAPID_PUBLIC_KEY='.$public);
        $this->info('VAPID_PRIVATE_KEY='.$private);
        $this->line('VAPID_SUBJECT=mailto:hello@example.com');
        $this->warn('Bu satirlari .env dosyaniza ekleyin; private key gizli tutulmali.');

        return self::SUCCESS;
    }
}
