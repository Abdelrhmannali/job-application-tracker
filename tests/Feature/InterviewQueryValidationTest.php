<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Interview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InterviewQueryValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_days_window_is_validated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['0', '366', 'abc'] as $value) {
            $this->getJson('/api/interviews/upcoming?days='.$value)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('days');
        }
    }

    public function test_an_empty_days_value_means_no_window(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        Interview::factory()->for($application)->create(['scheduled_at' => now()->addDays(3), 'completed' => false]);
        Interview::factory()->for($application)->create(['scheduled_at' => now()->addDays(200), 'completed' => false]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/interviews/upcoming?days=');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_the_window_still_limits_the_list(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        $soon = Interview::factory()->for($application)->create(['scheduled_at' => now()->addDays(3), 'completed' => false]);
        Interview::factory()->for($application)->create(['scheduled_at' => now()->addDays(200), 'completed' => false]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/interviews/upcoming?days=7');

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame($soon->id, $response->json('data.0.id'));
    }

    public function test_the_completed_flag_still_filters_the_list(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for($user)->create();
        $open = Interview::factory()->for($application)->create(['scheduled_at' => '2026-12-02 09:00:00', 'completed' => false]);
        $done = Interview::factory()->for($application)->create(['scheduled_at' => '2026-12-03 09:00:00', 'completed' => true]);
        Sanctum::actingAs($user);

        $url = "/api/applications/{$application->id}/interviews";

        $incomplete = $this->getJson($url.'?completed=0')->assertOk();
        $this->assertSame([$open->id], array_column($incomplete->json('data'), 'id'));

        $completed = $this->getJson($url.'?completed=1')->assertOk();
        $this->assertSame([$done->id], array_column($completed->json('data'), 'id'));
    }

    public function test_empty_date_filters_mean_no_filter(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for($user)->create();
        Interview::factory()->for($application)->create(['scheduled_at' => '2026-12-02 09:00:00']);
        Interview::factory()->for($application)->create(['scheduled_at' => '2027-01-20 09:00:00']);
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/applications/{$application->id}/interviews?scheduled_from=&scheduled_to=");

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_a_malformed_date_is_rejected(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/applications/{$application->id}/interviews?scheduled_from=12-02-2026")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_from');
    }
}
