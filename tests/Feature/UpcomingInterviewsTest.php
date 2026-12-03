<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Interview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpcomingInterviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_upcoming_interviews_require_authentication(): void
    {
        $this->getJson('/api/interviews/upcoming')->assertUnauthorized();
    }

    public function test_upcoming_interviews_are_empty_for_a_new_user(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/interviews/upcoming')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_upcoming_lists_only_future_incomplete_interviews_soonest_first(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create([
            'role' => 'Backend Engineer',
        ]);

        $later = Interview::factory()->for($application)->create([
            'scheduled_at' => now()->addDays(5),
            'completed' => false,
        ]);
        $sooner = Interview::factory()->for($application)->create([
            'scheduled_at' => now()->addDay(),
            'completed' => false,
        ]);
        Interview::factory()->for($application)->create([
            'scheduled_at' => now()->subDay(),
            'completed' => false,
        ]);
        Interview::factory()->for($application)->create([
            'scheduled_at' => now()->addDays(2),
            'completed' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/interviews/upcoming');

        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(
            [$sooner->id, $later->id],
            array_column($response->json('data'), 'id')
        );
        $response->assertJsonPath('data.0.application.role', 'Backend Engineer')
            ->assertJsonPath('data.0.application.company', $company->name);
    }

    public function test_upcoming_never_lists_other_users_interviews(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherApplication = Application::factory()->for($other)
            ->for(Company::factory()->for($other)->create())
            ->create();
        Interview::factory()->for($otherApplication)->create([
            'scheduled_at' => now()->addDay(),
            'completed' => false,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/interviews/upcoming')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_days_parameter_limits_how_far_ahead_to_look(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for($user)
            ->for(Company::factory()->for($user)->create())
            ->create();

        $soon = Interview::factory()->for($application)->create([
            'scheduled_at' => now()->addDays(2),
            'completed' => false,
        ]);
        Interview::factory()->for($application)->create([
            'scheduled_at' => now()->addDays(20),
            'completed' => false,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/interviews/upcoming?days=7')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->assertSame($soon->id, $response->json('data.0.id'));

        $this->getJson('/api/interviews/upcoming?days=30')->assertJsonCount(2, 'data');
    }
}
