<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_track_an_application(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/applications', [
            'company_id' => $company->id,
            'role' => 'Backend Engineer',
            'source' => 'linkedin',
            'job_url' => 'https://acme.example.com/jobs/42',
            'location' => 'Remote',
            'salary_min' => 60000,
            'salary_max' => 80000,
            'currency' => 'USD',
            'applied_at' => '2026-11-20',
            'notes' => 'Referred by a former colleague.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.role', 'Backend Engineer')
            ->assertJsonPath('data.status', 'applied')
            ->assertJsonPath('data.status_label', 'Applied')
            ->assertJsonPath('data.company.name', 'Acme Corp')
            ->assertJsonPath('data.salary.min', 60000)
            ->assertJsonPath('data.salary.currency', 'USD')
            ->assertJsonPath('data.applied_at', '2026-11-20');

        $this->assertDatabaseHas('applications', [
            'user_id' => $user->id,
            'company_id' => $company->id,
            'role' => 'Backend Engineer',
            'status' => 'applied',
        ]);
    }

    public function test_an_application_status_can_change_without_resending_its_company_or_role(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer']);
        Sanctum::actingAs($user);

        $this->patchJson("/api/applications/{$application->id}", ['status' => 'interview'])
            ->assertOk()
            ->assertJsonPath('data.status', 'interview')
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.role', 'Backend Engineer');
    }

    public function test_creating_an_application_requires_the_company_and_role(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/applications', ['status' => 'interview'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id', 'role']);
    }

    public function test_an_application_requires_a_company_the_user_owns(): void
    {
        $otherCompany = Company::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/applications', [
            'company_id' => $otherCompany->id,
            'role' => 'Backend Engineer',
        ])->assertUnprocessable()->assertJsonValidationErrors('company_id');
    }

    public function test_a_new_application_requires_a_company_that_is_not_deleted(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $company->delete();
        Sanctum::actingAs($user);

        $payload = ['company_id' => $company->id, 'role' => 'Backend Engineer'];
        $this->postJson('/api/applications', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('company_id');
        $this->assertDatabaseCount('applications', 0);

        $company->restore();
        $this->postJson('/api/applications', $payload)->assertCreated();
    }

    public function test_an_application_cannot_be_moved_to_a_deleted_company(): void
    {
        $user = User::factory()->create();
        $active = Company::factory()->for($user)->create();
        $deleted = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($active)->create();
        $deleted->delete();
        Sanctum::actingAs($user);

        $this->patchJson("/api/applications/{$application->id}", ['company_id' => $deleted->id])
            ->assertUnprocessable()->assertJsonValidationErrors('company_id');
        $this->assertDatabaseHas('applications', ['id' => $application->id, 'company_id' => $active->id]);
    }

    public function test_an_application_rejects_an_unknown_status(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/applications', [
            'company_id' => $company->id,
            'role' => 'Backend Engineer',
            'status' => 'ghosted',
        ])->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_the_minimum_salary_cannot_be_greater_than_the_maximum(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/applications', [
            'company_id' => $company->id,
            'role' => 'Backend Engineer',
            'salary_min' => 90000,
            'salary_max' => 70000,
        ])->assertUnprocessable()->assertJsonValidationErrors('salary_min');
    }

    public function test_partial_salary_updates_cannot_invert_the_stored_range(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create([
            'salary_min' => 60000,
            'salary_max' => 80000,
        ]);
        Sanctum::actingAs($user);

        $url = "/api/applications/{$application->id}";
        $this->patchJson($url, ['salary_min' => 85000])
            ->assertUnprocessable()->assertJsonValidationErrors('salary_min');
        $this->patchJson($url, ['salary_max' => 55000])
            ->assertUnprocessable()->assertJsonValidationErrors('salary_max');
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'salary_min' => 60000,
            'salary_max' => 80000,
        ]);

        $this->patchJson($url, ['salary_min' => 75000])
            ->assertOk()->assertJsonPath('data.salary.min', 75000)->assertJsonPath('data.salary.max', 80000);
        $this->patchJson($url, ['salary_min' => null, 'salary_max' => 55000])
            ->assertOk()->assertJsonPath('data.salary.min', null)->assertJsonPath('data.salary.max', 55000);
    }

    public function test_salary_validation_does_not_reveal_another_users_saved_salary(): void
    {
        $application = Application::factory()->create(['salary_min' => 60000, 'salary_max' => 80000]);
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson("/api/applications/{$application->id}", ['salary_min' => 85000])->assertNotFound();
    }

    public function test_a_user_only_lists_their_own_applications(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->create(['company_id' => $company->id, 'role' => 'Mine']);
        Application::factory()->for(User::factory())->create(['role' => 'Theirs']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Mine', $response->json('data.0.role'));
        $this->assertSame(1, $response->json('meta.total'));
    }

    public function test_applications_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->create([
            'company_id' => $company->id,
            'role' => 'Applied Role',
            'status' => ApplicationStatus::Applied,
        ]);
        Application::factory()->for($user)->create([
            'company_id' => $company->id,
            'role' => 'Offer Role',
            'status' => ApplicationStatus::Offer,
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?status=offer')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Offer Role', $response->json('data.0.role'));
    }

    public function test_applications_can_be_searched_by_role_or_company(): void
    {
        $user = User::factory()->create();
        $acme = Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        $globex = Company::factory()->for($user)->create(['name' => 'Globex']);
        Application::factory()->for($user)->create(['company_id' => $acme->id, 'role' => 'Platform Engineer']);
        Application::factory()->for($user)->create(['company_id' => $globex->id, 'role' => 'Data Analyst']);
        Sanctum::actingAs($user);

        $this->assertSame(1, $this->getJson('/api/applications?search=Globex')->json('meta.total'));
        $this->assertSame(1, $this->getJson('/api/applications?search=Platform')->json('meta.total'));
        $this->assertSame(0, $this->getJson('/api/applications?search=Nobody')->json('meta.total'));
    }

    public function test_applications_can_be_filtered_by_applied_date_range(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        foreach (['2026-01-10', '2026-02-10', '2026-03-10'] as $date) {
            Application::factory()->for($user)->for($company)->create(['applied_at' => $date]);
        }
        Sanctum::actingAs($user);

        $this->assertSame(2, $this->getJson('/api/applications?applied_from=2026-02-01')->json('meta.total'));
        $this->assertSame(2, $this->getJson('/api/applications?applied_to=2026-02-10')->json('meta.total'));
        $this->assertSame(1, $this->getJson('/api/applications?applied_from=2026-02-01&applied_to=2026-02-28')->json('meta.total'));
    }

    public function test_a_user_can_move_an_application_through_statuses(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/applications/{$application->id}", ['status' => 'interview'])
            ->assertOk()
            ->assertJsonPath('data.status', 'interview')
            ->assertJsonPath('data.status_label', 'Interviewing');

        $this->assertDatabaseHas('applications', ['id' => $application->id, 'status' => 'interview']);
    }

    public function test_an_application_shows_its_interviews(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        $application->interviews()->create([
            'type' => 'technical',
            'scheduled_at' => '2026-12-05 10:00:00',
            'duration_minutes' => 60,
        ]);
        Sanctum::actingAs($user);

        $this->getJson("/api/applications/{$application->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.interviews')
            ->assertJsonPath('data.interviews.0.type', 'technical');
    }

    public function test_a_user_can_delete_their_application(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/applications/{$application->id}")->assertNoContent();

        $this->assertSoftDeleted('applications', ['id' => $application->id]);
    }

    public function test_a_user_cannot_access_another_users_application(): void
    {
        $application = Application::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/applications/{$application->id}")->assertNotFound();
        $this->patchJson("/api/applications/{$application->id}", ['status' => 'offer'])->assertNotFound();
        $this->deleteJson("/api/applications/{$application->id}")->assertNotFound();

        $this->assertDatabaseHas('applications', ['id' => $application->id]);
    }

    public function test_applications_can_be_sorted_by_salary(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Low', 'salary_max' => 50000]);
        Application::factory()->for($user)->for($company)->create(['role' => 'High', 'salary_max' => 90000]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?sort=salary_max&direction=desc');

        $response->assertOk();
        $this->assertSame(['High', 'Low'], array_column($response->json('data'), 'role'));
    }
}
