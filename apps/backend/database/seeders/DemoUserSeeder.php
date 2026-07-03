<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

final class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('features.demo_users_enabled')) {
            return;
        }

        $password = (string) config('demo.password');

        foreach (config('demo.users') as $demoUser) {
            $user = User::query()->updateOrCreate(
                ['email' => $demoUser['email']],
                [
                    'name' => $demoUser['name'],
                    'password' => $password,
                    'email_verified_at' => ($demoUser['verified'] ?? false) ? now() : null,
                ],
            );

            $user->tokens()->delete();
        }
    }
}
