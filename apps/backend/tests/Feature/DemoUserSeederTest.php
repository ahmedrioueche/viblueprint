<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

final class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_users_are_not_seeded_when_disabled(): void
    {
        Config::set('features.demo_users_enabled', false);

        $this->seed(DemoUserSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_users_are_seeded_when_enabled(): void
    {
        Config::set('features.demo_users_enabled', true);
        Config::set('demo.password', 'password123');

        $this->seed(DemoUserSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'demo@viblueprint.test',
            'name' => 'Demo User',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'demo-unverified@viblueprint.test',
            'name' => 'Unverified Demo',
            'email_verified_at' => null,
        ]);

        $verifiedUser = User::query()->where('email', 'demo@viblueprint.test')->firstOrFail();
        $this->assertNotNull($verifiedUser->email_verified_at);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'demo@viblueprint.test',
            'password' => 'password123',
        ])->assertOk();
    }

    public function test_demo_user_seeder_is_idempotent(): void
    {
        Config::set('features.demo_users_enabled', true);

        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);

        $this->assertSame(2, User::query()->count());
    }
}
