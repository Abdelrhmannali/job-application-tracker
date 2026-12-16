<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_requests_are_limited_to_sixty_per_minute(): void
    {
        Sanctum::actingAs(User::factory()->create());

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->getJson('/api/user')->assertOk();
        }

        $this->getJson('/api/user')->assertStatus(429);
    }

    public function test_the_limit_applies_per_user(): void
    {
        Sanctum::actingAs(User::factory()->create());

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->getJson('/api/user')->assertOk();
        }

        $this->getJson('/api/user')->assertStatus(429);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/user')->assertOk();
    }

    public function test_unauthenticated_requests_do_not_consume_the_limit(): void
    {
        for ($attempt = 0; $attempt < 70; $attempt++) {
            $this->getJson('/api/user')->assertUnauthorized();
        }

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/user')->assertOk();
    }
}
