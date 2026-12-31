<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SearchLiteralTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_percent_sign_searches_literally(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Growth 50% Target']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?search='.urlencode('50%'));

        $response->assertOk();
        $this->assertSame(['Growth 50% Target'], array_column($response->json('data'), 'role'));
    }

    public function test_an_underscore_searches_literally(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Backend_Engineer']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?search='.urlencode('Backend_'));

        $response->assertOk();
        $this->assertSame(['Backend_Engineer'], array_column($response->json('data'), 'role'));
    }

    public function test_the_escape_character_itself_searches_literally(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Ship it! Now']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?search='.urlencode('!'));

        $response->assertOk();
        $this->assertSame(['Ship it! Now'], array_column($response->json('data'), 'role'));
    }

    public function test_a_wildcard_only_search_does_not_match_every_row(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Designer']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?search='.urlencode('%'));

        $response->assertOk();
        $this->assertSame(0, $response->json('meta.total'));
    }

    public function test_a_company_search_is_literal_too(): void
    {
        $user = User::factory()->create();
        Company::factory()->for($user)->create(['name' => 'Acme 100% Remote']);
        Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/companies?search='.urlencode('100%'));

        $response->assertOk();
        $this->assertSame(['Acme 100% Remote'], array_column($response->json('data'), 'name'));
    }

    public function test_a_plain_term_still_matches_inside_a_word(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Globex']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Platform Engineer']);
        Sanctum::actingAs($user);

        $this->assertSame(1, $this->getJson('/api/applications?search=Engineer')->json('meta.total'));
        $this->assertSame(1, $this->getJson('/api/applications?search=Globex')->json('meta.total'));
    }
}
