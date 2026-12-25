<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyFilterValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unknown_sort_column_is_rejected(): void
    {
        $user = User::factory()->create();
        Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Sanctum::actingAs($user);

        $this->getJson('/api/companies?sort=id')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort')
            ->assertJsonPath('errors.sort.0', 'The sort column must be one of: name, created_at, applications_count.');
    }

    public function test_an_unknown_direction_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/companies?direction=sideways')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('direction')
            ->assertJsonPath('errors.direction.0', 'The direction must be either asc or desc.');
    }

    public function test_an_overlong_search_term_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/companies?search='.str_repeat('a', 256))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');
    }

    public function test_empty_filter_values_are_treated_as_no_filter(): void
    {
        $user = User::factory()->create();
        Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Company::factory()->for($user)->create(['name' => 'Zebra Inc']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/companies?search=&sort=&direction=');

        $response->assertOk();
        $this->assertSame(['Acme Corp', 'Zebra Inc'], array_column($response->json('data'), 'name'));
    }

    public function test_search_and_sort_still_narrow_the_list(): void
    {
        $user = User::factory()->create();
        $alpha = Company::factory()->for($user)->create(['name' => 'Alpha Labs']);
        $beta = Company::factory()->for($user)->create(['name' => 'Beta Works']);
        $gamma = Company::factory()->for($user)->create(['name' => 'Gamma Group']);
        Application::factory()->for($user)->for($beta)->count(2)->create();
        Application::factory()->for($user)->for($alpha)->create();
        Sanctum::actingAs($user);

        $sorted = $this->getJson('/api/companies?sort=applications_count&direction=desc');

        $sorted->assertOk();
        $this->assertSame([$beta->id, $alpha->id, $gamma->id], array_column($sorted->json('data'), 'id'));

        $searched = $this->getJson('/api/companies?search=Works');

        $searched->assertOk();
        $this->assertSame(['Beta Works'], array_column($searched->json('data'), 'name'));
    }
}
