<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationStatusHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_history_requires_authentication(): void
    {
        $application = Application::factory()->create();

        $this->getJson("/api/applications/{$application->id}/history")->assertUnauthorized();
    }

    public function test_the_first_status_is_recorded_when_an_application_is_created(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/applications', [
            'company_id' => $company->id,
            'role' => 'Backend Engineer',
        ])->assertCreated();

        $application = Application::query()->firstOrFail();

        $this->assertDatabaseHas('application_status_changes', [
            'application_id' => $application->id,
            'from_status' => null,
            'to_status' => 'applied',
        ]);
    }

    public function test_changing_the_status_appends_an_entry_with_the_previous_status(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create([
            'status' => ApplicationStatus::Applied,
        ]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/applications/{$application->id}", [
            'status' => 'screening',
        ])->assertOk()->assertJsonPath('data.status', 'screening');

        $this->assertDatabaseHas('application_status_changes', [
            'application_id' => $application->id,
            'from_status' => 'applied',
            'to_status' => 'screening',
        ]);
    }

    public function test_editing_another_field_does_not_touch_the_timeline(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create([
            'status' => ApplicationStatus::Applied,
        ]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/applications/{$application->id}", [
            'notes' => 'Recruiter asked for a portfolio.',
        ])->assertOk();

        $this->assertSame(1, $application->statusChanges()->count());
    }

    public function test_the_timeline_lists_every_move_oldest_first(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create([
            'status' => ApplicationStatus::Applied,
        ]);

        $application->update(['status' => ApplicationStatus::Screening]);
        $application->update(['status' => ApplicationStatus::Interview]);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/applications/{$application->id}/history")->assertOk();

        $response->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.from_status', null)
            ->assertJsonPath('data.0.to_status', 'applied')
            ->assertJsonPath('data.1.from_status', 'applied')
            ->assertJsonPath('data.1.to_status', 'screening')
            ->assertJsonPath('data.2.from_status', 'screening')
            ->assertJsonPath('data.2.to_status', 'interview')
            ->assertJsonPath('data.2.to_status_label', 'Interviewing');
    }

    public function test_the_show_response_carries_the_timeline(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create([
            'status' => ApplicationStatus::Offer,
        ]);
        Sanctum::actingAs($user);

        $this->getJson("/api/applications/{$application->id}")
            ->assertOk()
            ->assertJsonPath('data.status_history.0.to_status', 'offer')
            ->assertJsonPath('data.status_history.0.from_status', null);
    }

    public function test_another_users_timeline_is_not_found(): void
    {
        $application = Application::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/applications/{$application->id}/history")->assertNotFound();
    }
}
