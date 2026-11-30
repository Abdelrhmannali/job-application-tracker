<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Interview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_require_authentication(): void
    {
        $this->getJson('/api/stats')->assertUnauthorized();
    }

    public function test_stats_are_empty_for_a_new_user(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('data.total_applications', 0)
            ->assertJsonPath('data.response_rate', null)
            ->assertJsonPath('data.interview_rate', null)
            ->assertJsonPath('data.by_status.offer', 0);
    }

    public function test_stats_summarise_only_the_users_applications(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $make = fn (string $status) => Application::factory()
            ->for($user)->for($company)->create(['status' => $status]);

        $make('applied');
        $make('applied');
        $make('rejected');
        $interviewing = $make('interview');
        $make('withdrawn');

        Interview::factory()->for($interviewing)->create([
            'scheduled_at' => now()->addDays(3),
            'completed' => false,
        ]);
        Interview::factory()->for($interviewing)->create([
            'scheduled_at' => now()->subDays(3),
            'completed' => true,
        ]);

        $other = User::factory()->create();
        Application::factory()->for($other)
            ->for(Company::factory()->for($other)->create())
            ->create(['status' => 'offer']);

        Sanctum::actingAs($user);

        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('data.total_applications', 5)
            ->assertJsonPath('data.active_applications', 3)
            ->assertJsonPath('data.by_status.applied', 2)
            ->assertJsonPath('data.by_status.offer', 0)
            ->assertJsonPath('data.response_rate', 0.5)
            ->assertJsonPath('data.interview_rate', 0.2)
            ->assertJsonPath('data.upcoming_interviews', 1);
    }
}
