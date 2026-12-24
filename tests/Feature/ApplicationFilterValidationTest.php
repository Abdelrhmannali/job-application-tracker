<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationFilterValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unknown_follow_up_filter_is_rejected(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer']);
        Sanctum::actingAs($user);

        $this->getJson('/api/applications?follow_up=soon')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('follow_up')
            ->assertJsonPath('errors.follow_up.0', 'The follow_up filter must be either due or overdue.');
    }

    public function test_an_unknown_follow_up_filter_is_rejected_by_the_csv_export(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/applications/export?follow_up=soon')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('follow_up');
    }

    public function test_an_unknown_status_filter_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/applications?status=offered')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_an_invalid_company_filter_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/applications?company_id=acme')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');

        $this->getJson('/api/applications?company_id=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');
    }

    public function test_an_invalid_date_filter_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/applications?applied_from=last-tuesday')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('applied_from');

        $this->getJson('/api/applications?applied_to=2026-02-30')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('applied_to');
    }

    public function test_an_unknown_sort_column_or_direction_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/applications?sort=notes')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');

        $this->getJson('/api/applications?direction=sideways')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('direction');
    }

    public function test_empty_filter_values_are_treated_as_no_filter(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer', 'status' => ApplicationStatus::Applied]);
        Application::factory()->for($user)->for($company)->create(['role' => 'Designer', 'status' => ApplicationStatus::Interview]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?status=&company_id=&applied_from=&applied_to=&follow_up=&search=&sort=&direction=');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_valid_filters_still_narrow_the_list(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create([
            'role' => 'Backend Engineer',
            'status' => ApplicationStatus::Interview,
            'follow_up_date' => today()->subDays(2),
        ]);
        Application::factory()->for($user)->for($company)->create([
            'role' => 'Designer',
            'status' => ApplicationStatus::Interview,
            'follow_up_date' => today()->addWeek(),
        ]);
        Application::factory()->for($user)->for($company)->create([
            'role' => 'Data Analyst',
            'status' => ApplicationStatus::Applied,
            'follow_up_date' => today()->subDays(5),
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?status=interview&follow_up=overdue&sort=follow_up_date&direction=asc');

        $response->assertOk();
        $this->assertSame(['Backend Engineer'], array_column($response->json('data'), 'role'));
    }
}
