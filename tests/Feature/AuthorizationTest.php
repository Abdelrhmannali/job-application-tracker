<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Interview;
use App\Models\SavedFilter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_policies_allow_the_owner_and_refuse_everyone_else(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $company = Company::factory()->for($owner)->create();
        $application = Application::factory()->for($owner)->for($company)->create();
        $interview = Interview::factory()->for($application)->create();
        $savedFilter = SavedFilter::factory()->for($owner)->create();

        foreach ([$company, $application, $interview, $savedFilter] as $record) {
            foreach (['view', 'update', 'delete'] as $ability) {
                $this->assertTrue(
                    Gate::forUser($owner)->allows($ability, $record),
                    class_basename($record)." should allow {$ability} for its owner",
                );
                $this->assertFalse(
                    Gate::forUser($other)->allows($ability, $record),
                    class_basename($record)." should refuse {$ability} for another user",
                );
            }
        }
    }

    public function test_every_owned_endpoint_answers_not_found_for_another_users_record(): void
    {
        $owner = User::factory()->create();
        $company = Company::factory()->for($owner)->create();
        $application = Application::factory()->for($owner)->for($company)->create();
        $interview = Interview::factory()->for($application)->create();
        $savedFilter = SavedFilter::factory()->for($owner)->create();

        Sanctum::actingAs(User::factory()->create());

        $calls = [
            ['get', "/api/companies/{$company->id}"],
            ['patch', "/api/companies/{$company->id}", ['name' => 'Hijacked']],
            ['delete', "/api/companies/{$company->id}"],
            ['get', "/api/applications/{$application->id}"],
            ['patch', "/api/applications/{$application->id}", ['role' => 'Hijacked']],
            ['get', "/api/applications/{$application->id}/history"],
            ['get', "/api/applications/{$application->id}/interviews"],
            ['post', "/api/applications/{$application->id}/interviews", ['scheduled_at' => '2027-01-01 10:00:00']],
            ['delete', "/api/applications/{$application->id}"],
            ['get', "/api/interviews/{$interview->id}"],
            ['patch', "/api/interviews/{$interview->id}", ['completed' => true]],
            ['delete', "/api/interviews/{$interview->id}"],
            ['get', "/api/saved-filters/{$savedFilter->id}"],
            ['patch', "/api/saved-filters/{$savedFilter->id}", ['name' => 'Hijacked']],
            ['delete', "/api/saved-filters/{$savedFilter->id}"],
            ['get', "/api/saved-filters/{$savedFilter->id}/applications"],
        ];

        foreach ($calls as $call) {
            $response = $this->json($call[0], $call[1], $call[2] ?? []);

            $this->assertSame(404, $response->status(), "{$call[0]} {$call[1]} should answer 404");
        }

        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => $company->name]);
        $this->assertDatabaseHas('applications', ['id' => $application->id, 'role' => $application->role]);
        $this->assertDatabaseHas('interviews', ['id' => $interview->id, 'completed' => false]);
        $this->assertDatabaseHas('saved_filters', ['id' => $savedFilter->id, 'name' => $savedFilter->name]);
    }

    public function test_a_refused_record_does_not_say_why(): void
    {
        $company = Company::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/companies/{$company->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Not found.');
    }

    public function test_the_owner_still_reaches_their_own_records(): void
    {
        $owner = User::factory()->create();
        $company = Company::factory()->for($owner)->create();
        $application = Application::factory()->for($owner)->for($company)->create();

        Sanctum::actingAs($owner);

        $this->getJson("/api/companies/{$company->id}")->assertOk();
        $this->getJson("/api/applications/{$application->id}")->assertOk();
        $this->patchJson("/api/applications/{$application->id}", ['notes' => 'Still mine'])->assertOk();
    }
}
