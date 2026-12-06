<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\SavedFilter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SavedFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_filters_require_authentication(): void
    {
        $this->getJson('/api/saved-filters')->assertUnauthorized();
    }

    public function test_a_user_can_save_a_filter(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/saved-filters', [
            'name' => 'Backend roles in Cairo',
            'filters' => [
                'status' => 'interview',
                'search' => 'backend',
                'applied_from' => '2026-11-01',
                'applied_to' => '2026-11-30',
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Backend roles in Cairo')
            ->assertJsonPath('data.filters.status', 'interview')
            ->assertJsonPath('data.filters.search', 'backend');

        $this->assertDatabaseHas('saved_filters', [
            'user_id' => $user->id,
            'name' => 'Backend roles in Cairo',
        ]);
    }

    public function test_a_filter_name_is_unique_per_user(): void
    {
        $user = User::factory()->create();
        SavedFilter::factory()->for($user)->create(['name' => 'Remote roles']);
        Sanctum::actingAs($user);

        $this->postJson('/api/saved-filters', [
            'name' => 'Remote roles',
            'filters' => ['status' => 'applied'],
        ])->assertUnprocessable()->assertJsonValidationErrors('name');

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/saved-filters', [
            'name' => 'Remote roles',
            'filters' => ['status' => 'applied'],
        ])->assertCreated();
    }

    public function test_a_saved_filter_rejects_unknown_keys_and_foreign_values(): void
    {
        $otherCompany = Company::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/saved-filters', [
            'name' => 'Broken',
            'filters' => [
                'status' => 'nope',
                'company_id' => $otherCompany->id,
                'sort' => 'role',
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['filters', 'filters.status', 'filters.company_id']);
    }

    public function test_a_user_only_lists_their_own_saved_filters_alphabetically(): void
    {
        $user = User::factory()->create();
        SavedFilter::factory()->for($user)->create(['name' => 'Zeta']);
        SavedFilter::factory()->for($user)->create(['name' => 'Alpha']);
        SavedFilter::factory()->for(User::factory())->create(['name' => 'Someone else']);
        Sanctum::actingAs($user);

        $this->getJson('/api/saved-filters')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.1.name', 'Zeta');
    }

    public function test_another_users_saved_filter_is_not_found(): void
    {
        $savedFilter = SavedFilter::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/saved-filters/{$savedFilter->id}")->assertNotFound();
        $this->patchJson("/api/saved-filters/{$savedFilter->id}", ['name' => 'Mine now'])->assertNotFound();
        $this->deleteJson("/api/saved-filters/{$savedFilter->id}")->assertNotFound();
        $this->getJson("/api/saved-filters/{$savedFilter->id}/applications")->assertNotFound();
    }

    public function test_a_saved_filter_can_be_renamed_and_updated(): void
    {
        $user = User::factory()->create();
        $savedFilter = SavedFilter::factory()->for($user)->create([
            'name' => 'Old name',
            'filters' => ['status' => 'applied'],
        ]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/saved-filters/{$savedFilter->id}", [
            'name' => 'New name',
            'filters' => ['status' => 'offer'],
        ])->assertOk()
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonPath('data.filters.status', 'offer');

        $this->patchJson("/api/saved-filters/{$savedFilter->id}", ['name' => 'New name'])->assertOk();
    }

    public function test_a_saved_filter_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $savedFilter = SavedFilter::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/saved-filters/{$savedFilter->id}")->assertNoContent();

        $this->assertDatabaseMissing('saved_filters', ['id' => $savedFilter->id]);
    }

    public function test_running_a_saved_filter_lists_only_matching_applications(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Acme']);
        $otherCompany = Company::factory()->for($user)->create(['name' => 'Globex']);

        Application::factory()->for($user)->for($company)->create([
            'role' => 'Backend Engineer',
            'status' => ApplicationStatus::Interview,
        ]);
        Application::factory()->for($user)->for($company)->create([
            'role' => 'Backend Intern',
            'status' => ApplicationStatus::Applied,
        ]);
        Application::factory()->for($user)->for($otherCompany)->create([
            'role' => 'Designer',
            'status' => ApplicationStatus::Interview,
        ]);
        Application::factory()->for(User::factory())->create([
            'role' => 'Backend Engineer',
            'status' => ApplicationStatus::Interview,
        ]);

        $savedFilter = SavedFilter::factory()->for($user)->create([
            'filters' => ['status' => 'interview', 'search' => 'backend'],
        ]);
        Sanctum::actingAs($user);

        $this->getJson("/api/saved-filters/{$savedFilter->id}/applications")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'Backend Engineer')
            ->assertJsonPath('data.0.company.name', 'Acme');
    }

    public function test_running_a_saved_filter_can_narrow_to_one_company(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $otherCompany = Company::factory()->for($user)->create();

        Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer']);
        Application::factory()->for($user)->for($otherCompany)->create(['role' => 'Platform Engineer']);

        $savedFilter = SavedFilter::factory()->for($user)->create([
            'filters' => ['company_id' => $company->id],
        ]);
        Sanctum::actingAs($user);

        $this->getJson("/api/saved-filters/{$savedFilter->id}/applications")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'Backend Engineer');
    }
}
