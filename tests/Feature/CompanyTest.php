<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_create_a_company(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/companies', [
            'name' => 'Acme Corp',
            'website' => 'https://acme.example.com',
            'location' => 'Cairo, EG',
            'notes' => 'Met the recruiter at a meetup.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Acme Corp')
            ->assertJsonPath('data.website', 'https://acme.example.com');

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'name' => 'Acme Corp',
        ]);
    }

    public function test_a_company_requires_a_name(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/companies', ['website' => 'not-a-url'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'website']);
    }

    public function test_company_names_are_unique_per_user(): void
    {
        $user = User::factory()->create();
        Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Sanctum::actingAs($user);

        $this->postJson('/api/companies', ['name' => 'Acme Corp'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_two_users_can_track_a_company_with_the_same_name(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        Company::factory()->for($first)->create(['name' => 'Acme Corp']);
        Sanctum::actingAs($second);

        $this->postJson('/api/companies', ['name' => 'Acme Corp'])->assertCreated();
    }

    public function test_a_user_only_lists_their_own_companies(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Company::factory()->for($user)->create(['name' => 'Mine']);
        Company::factory()->for($other)->create(['name' => 'Theirs']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/companies')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Mine', $response->json('data.0.name'));
    }

    public function test_a_user_can_update_their_company(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Old Name']);
        Sanctum::actingAs($user);

        $this->patchJson("/api/companies/{$company->id}", ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'New Name']);
    }

    public function test_a_user_cannot_access_another_users_company(): void
    {
        $company = Company::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/companies/{$company->id}")->assertNotFound();
        $this->patchJson("/api/companies/{$company->id}", ['name' => 'Hijacked'])->assertNotFound();
        $this->deleteJson("/api/companies/{$company->id}")->assertNotFound();

        $this->assertDatabaseHas('companies', ['id' => $company->id]);
    }

    public function test_deleting_a_company_deletes_its_applications(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/companies/{$company->id}")->assertNoContent();

        $this->assertSoftDeleted('companies', ['id' => $company->id]);
        $this->assertSoftDeleted('applications', ['id' => $application->id]);
    }

    public function test_companies_can_be_sorted_by_application_count(): void
    {
        $user = User::factory()->create();
        $quiet = Company::factory()->for($user)->create(['name' => 'Alpha']);
        $busy = Company::factory()->for($user)->create(['name' => 'Beta']);
        Application::factory()->for($user)->for($busy)->count(3)->create();
        Application::factory()->for($user)->for($quiet)->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/companies?sort=applications_count&direction=desc');

        $response->assertOk();
        $this->assertSame([$busy->id, $quiet->id], array_column($response->json('data'), 'id'));
    }

    public function test_company_sorting_falls_back_to_name_for_unknown_columns(): void
    {
        $user = User::factory()->create();
        Company::factory()->for($user)->create(['name' => 'Zebra Inc']);
        Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/companies?sort=id&direction=desc');

        $response->assertOk();
        $this->assertSame(['Zebra Inc', 'Acme Corp'], array_column($response->json('data'), 'name'));
    }
}
