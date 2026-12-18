<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Interview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_an_application_soft_deletes_it_and_its_interviews(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for($user)->create();
        $interview = Interview::factory()->for($application)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/applications/{$application->id}")->assertNoContent();

        $this->assertSoftDeleted('applications', ['id' => $application->id]);
        $this->assertSoftDeleted('interviews', ['id' => $interview->id]);

        $this->getJson('/api/applications')->assertJsonCount(0, 'data');
        $this->getJson("/api/applications/{$application->id}")->assertNotFound();
        $this->getJson("/api/interviews/{$interview->id}")->assertNotFound();
    }

    public function test_a_trashed_application_can_be_restored_with_its_interviews(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for($user)->create();
        $interview = Interview::factory()->for($application)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/applications/{$application->id}")->assertNoContent();

        $this->postJson("/api/applications/{$application->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $application->id);

        $this->assertDatabaseHas('applications', ['id' => $application->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('interviews', ['id' => $interview->id, 'deleted_at' => null]);

        $this->getJson("/api/applications/{$application->id}")->assertOk();
        $this->getJson("/api/interviews/{$interview->id}")->assertOk();
    }

    public function test_restoring_an_application_requires_authentication(): void
    {
        $application = Application::factory()->create();
        $application->delete();

        $this->postJson("/api/applications/{$application->id}/restore")->assertUnauthorized();
    }

    public function test_a_user_cannot_restore_another_users_application(): void
    {
        $application = Application::factory()->for(User::factory())->create();
        $application->delete();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/applications/{$application->id}/restore")->assertNotFound();

        $this->assertSoftDeleted('applications', ['id' => $application->id]);
    }

    public function test_deleting_a_company_soft_deletes_its_applications_and_restoring_brings_them_back(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create();
        $interview = Interview::factory()->for($application)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/companies/{$company->id}")->assertNoContent();

        $this->assertSoftDeleted('companies', ['id' => $company->id]);
        $this->assertSoftDeleted('applications', ['id' => $application->id]);
        $this->assertSoftDeleted('interviews', ['id' => $interview->id]);

        $this->postJson("/api/companies/{$company->id}/restore")->assertOk();

        $this->assertDatabaseHas('companies', ['id' => $company->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('applications', ['id' => $application->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('interviews', ['id' => $interview->id, 'deleted_at' => null]);
    }

    public function test_a_company_restore_only_brings_back_records_deleted_by_the_cascade(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $kept = Application::factory()->for($user)->for($company)->create();
        $removed = Application::factory()->for($user)->for($company)->create();
        $keptInterview = Interview::factory()->for($kept)->create();
        $removedInterview = Interview::factory()->for($kept)->create();
        $interviewOfRemovedApplication = Interview::factory()->for($removed)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/interviews/{$removedInterview->id}")->assertNoContent();
        $this->deleteJson("/api/applications/{$removed->id}")->assertNoContent();
        $this->deleteJson("/api/companies/{$company->id}")->assertNoContent();

        $this->postJson("/api/companies/{$company->id}/restore")->assertOk();

        $this->assertNotSoftDeleted($kept);
        $this->assertNotSoftDeleted($keptInterview);
        $this->assertSoftDeleted($removed);
        $this->assertSoftDeleted($removedInterview);
        $this->assertSoftDeleted($interviewOfRemovedApplication);

        // Once restored, the next standalone delete must remain standalone.
        $this->deleteJson("/api/applications/{$kept->id}")->assertNoContent();
        $this->deleteJson("/api/companies/{$company->id}")->assertNoContent();
        $this->postJson("/api/companies/{$company->id}/restore")->assertOk();
        $this->assertSoftDeleted($kept);
        $this->assertSoftDeleted($keptInterview);
    }

    public function test_an_application_cannot_be_restored_while_its_company_is_deleted(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/companies/{$company->id}")->assertNoContent();

        $this->postJson("/api/applications/{$application->id}/restore")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Restore the company first.');
        $this->assertSoftDeleted($application);
    }

    public function test_trashed_applications_are_excluded_from_the_csv_export(): void
    {
        $user = User::factory()->create();
        $kept = Application::factory()->for($user)->create(['role' => 'Kept Role']);
        $trashed = Application::factory()->for($user)->create(['role' => 'Trashed Role']);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/applications/{$trashed->id}")->assertNoContent();

        $response = $this->get('/api/applications/export');
        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('Kept Role', $content);
        $this->assertStringNotContainsString('Trashed Role', $content);
    }
}
