<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateUser extends Command
{
    protected $signature = 'user:create
        {email : Kullanıcı e-posta adresi}
        {--name= : Görünen ad}
        {--password= : Parola (verilmezse üretilir)}
        {--admin : Yönetici yetkisi ver}';

    protected $description = 'Yeni bir kullanıcı oluşturur';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (User::query()->where('email', $email)->exists()) {
            $this->error("Bu e-posta ile bir kullanıcı zaten var: {$email}");

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: Str::password(16));
        $generated = $this->option('password') === null;

        $user = User::create([
            'name' => (string) ($this->option('name') ?: Str::before($email, '@')),
            'email' => $email,
            'password' => $password,
        ]);

        $user->forceFill(['role' => $this->option('admin') ? 'admin' : 'member'])->save();

        $this->info("Kullanıcı oluşturuldu: {$user->email}");

        if ($generated) {
            $this->warn("Üretilen parola: {$password}");
        }

        return self::SUCCESS;
    }
}
