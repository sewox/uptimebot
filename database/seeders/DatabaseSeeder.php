<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@uptimebot.test'],
            [
                'name' => 'Yönetici',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $admin->forceFill(['is_admin' => true])->save();
    }
}
