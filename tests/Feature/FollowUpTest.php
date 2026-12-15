<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FollowUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_follow_up_date_can_be_set_and_updated(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/applications', [
            'company_id' => $company->id,
            'role' => 'Backend Engineer',
            'follow_up_date' => '2027-01-15',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.follow_up_date', '2027-01-15');

        $id = $response->json('data.id');

        $this->patchJson("/api/applications/{$id}", ['follow_up_date' => '2027-02-01'])
            ->assertOk()
            ->assertJsonPath('data.follow_up_date', '2027-02-01');

        $this->patchJson("/api/applications/{$id}", ['follow_up_date' => null])
            ->assertOk()
            ->assertJsonPath('data.follow_up_date', null);
    }

    public function test_a_follow_up_date_must_be_a_valid_date(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/applications', [
            'company_id' => $company->id,
            'role' => 'Backend Engineer',
            'follow_up_date' => 'next-tuesday',
        ])->assertUnprocessable()->assertJsonValidationErrors('follow_up_date');
    }

    public function test_applications_can_be_filtered_to_due_follow_ups(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Due Today', 'follow_up_date' => today()]);
        Application::factory()->for($user)->for($company)->create(['role' => 'Next Week', 'follow_up_date' => today()->addWeek()]);
        Application::factory()->for($user)->for($company)->create(['role' => 'No Date', 'follow_up_date' => null]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?follow_up=due');

        $response->assertOk();
        $this->assertSame(['Due Today'], array_column($response->json('data'), 'role'));
    }

    public function test_applications_can_be_filtered_to_overdue_follow_ups(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Overdue', 'follow_up_date' => today()->subDays(3)]);
        Application::factory()->for($user)->for($company)->create(['role' => 'Due Today', 'follow_up_date' => today()]);
        Application::factory()->for($user)->for($company)->create(['role' => 'No Date', 'follow_up_date' => null]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?follow_up=overdue');

        $response->assertOk();
        $this->assertSame(['Overdue'], array_column($response->json('data'), 'role'));
    }

    public function test_applications_can_be_sorted_by_follow_up_date(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Later', 'follow_up_date' => '2027-03-01']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Sooner', 'follow_up_date' => '2027-01-10']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?sort=follow_up_date&direction=asc');

        $response->assertOk();
        $this->assertSame(['Sooner', 'Later'], array_column($response->json('data'), 'role'));
    }

    public function test_a_saved_filter_can_match_overdue_follow_ups(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Overdue', 'follow_up_date' => today()->subDay()]);
        Application::factory()->for($user)->for($company)->create(['role' => 'Future', 'follow_up_date' => today()->addDays(5)]);
        Sanctum::actingAs($user);

        $filter = $this->postJson('/api/saved-filters', [
            'name' => 'Needs a nudge',
            'filters' => ['follow_up' => 'overdue'],
        ])->assertCreated();

        $response = $this->getJson('/api/saved-filters/'.$filter->json('data.id').'/applications');

        $response->assertOk();
        $this->assertSame(['Overdue'], array_column($response->json('data'), 'role'));
    }
}
