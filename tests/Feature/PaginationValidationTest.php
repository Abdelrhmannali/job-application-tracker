<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaginationValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_invalid_page_size_is_rejected_on_the_application_list(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['0', '101', 'ten', '-5'] as $value) {
            $this->getJson('/api/applications?per_page='.$value)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('per_page');
        }
    }

    public function test_an_invalid_page_size_is_rejected_on_the_company_list(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/companies?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_an_invalid_page_size_is_rejected_when_running_a_saved_filter(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $filter = $this->postJson('/api/saved-filters', [
            'name' => 'Remote roles',
            'filters' => ['search' => 'engineer'],
        ])->assertCreated();

        $this->getJson('/api/saved-filters/'.$filter->json('data.id').'/applications?per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_an_invalid_page_number_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['0', '-1', 'two'] as $value) {
            $this->getJson('/api/applications?page='.$value)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('page');
        }

        $this->getJson('/api/companies?page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');
    }

    public function test_an_invalid_page_number_is_rejected_when_running_a_saved_filter(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $filter = $this->postJson('/api/saved-filters', [
            'name' => 'Backend roles',
            'filters' => ['search' => 'backend'],
        ])->assertCreated();

        $this->getJson('/api/saved-filters/'.$filter->json('data.id').'/applications?page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');
    }

    public function test_a_valid_page_number_still_paginates(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->count(3)->create();
        Sanctum::actingAs($user);

        $first = $this->getJson('/api/applications?per_page=2&page=1')->assertOk();
        $second = $this->getJson('/api/applications?per_page=2&page=2')->assertOk();

        $this->assertCount(2, $first->json('data'));
        $this->assertCount(1, $second->json('data'));
        $this->assertSame(2, $second->json('meta.current_page'));
        $this->assertNotSame($first->json('data.0.id'), $second->json('data.0.id'));
    }

    public function test_a_valid_page_size_is_honoured(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->count(3)->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?per_page=2');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame(2, $response->json('meta.per_page'));
        $this->assertSame(3, $response->json('meta.total'));
    }

    public function test_an_empty_page_size_falls_back_to_the_default(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->count(20)->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?per_page=');

        $response->assertOk();
        $this->assertCount(15, $response->json('data'));
        $this->assertSame(15, $response->json('meta.per_page'));
    }
}
