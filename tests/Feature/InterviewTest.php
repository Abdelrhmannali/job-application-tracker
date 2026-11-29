<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InterviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_schedule_an_interview(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        $response = $this->postJson("/api/applications/{$application->id}/interviews", [
            'type' => 'technical',
            'scheduled_at' => '2026-12-08 14:00:00',
            'duration_minutes' => 60,
            'location' => 'Google Meet',
            'notes' => 'Live coding exercise.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'technical')
            ->assertJsonPath('data.type_label', 'Technical interview')
            ->assertJsonPath('data.completed', false)
            ->assertJsonPath('data.application_id', $application->id);

        $this->assertDatabaseHas('interviews', [
            'application_id' => $application->id,
            'type' => 'technical',
            'duration_minutes' => 60,
        ]);
    }

    public function test_an_interview_defaults_to_the_technical_type(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        $this->postJson("/api/applications/{$application->id}/interviews", [
            'scheduled_at' => '2026-12-08 14:00:00',
        ])->assertCreated()->assertJsonPath('data.type', 'technical');
    }

    public function test_an_interview_requires_a_valid_type_and_date(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        $this->postJson("/api/applications/{$application->id}/interviews", [
            'type' => 'coffee-chat',
        ])->assertUnprocessable()->assertJsonValidationErrors(['type', 'scheduled_at']);
    }

    public function test_interviews_are_listed_in_scheduled_order(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        $application->interviews()->create(['type' => 'hr', 'scheduled_at' => '2026-12-10 09:00:00']);
        $application->interviews()->create(['type' => 'phone', 'scheduled_at' => '2026-12-02 09:00:00']);
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/applications/{$application->id}/interviews")->assertOk();

        $this->assertSame(['phone', 'hr'], array_column($response->json('data'), 'type'));
    }

    public function test_a_user_can_mark_an_interview_as_completed(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        $interview = $application->interviews()->create([
            'type' => 'phone',
            'scheduled_at' => '2026-12-02 09:00:00',
        ]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/interviews/{$interview->id}", ['completed' => true])
            ->assertOk()
            ->assertJsonPath('data.completed', true);

        $this->assertDatabaseHas('interviews', ['id' => $interview->id, 'completed' => true]);
    }

    public function test_a_user_can_delete_an_interview(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        $interview = $application->interviews()->create([
            'type' => 'phone',
            'scheduled_at' => '2026-12-02 09:00:00',
        ]);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/interviews/{$interview->id}")->assertNoContent();

        $this->assertDatabaseMissing('interviews', ['id' => $interview->id]);
    }

    public function test_a_user_cannot_schedule_an_interview_on_another_users_application(): void
    {
        $application = Application::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/applications/{$application->id}/interviews", [
            'scheduled_at' => '2026-12-08 14:00:00',
        ])->assertNotFound();

        $this->assertDatabaseCount('interviews', 0);
    }

    public function test_a_user_cannot_access_another_users_interview(): void
    {
        $application = Application::factory()->for(User::factory())->create();
        $interview = $application->interviews()->create([
            'type' => 'phone',
            'scheduled_at' => '2026-12-02 09:00:00',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/interviews/{$interview->id}")->assertNotFound();
        $this->patchJson("/api/interviews/{$interview->id}", ['completed' => true])->assertNotFound();
        $this->deleteJson("/api/interviews/{$interview->id}")->assertNotFound();
    }
}
