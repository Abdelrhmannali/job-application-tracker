<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrashListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_list_hides_trashed_rows_by_default(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Active']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Deleted'])->delete();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications');

        $response->assertOk();
        $this->assertSame(['Active'], array_column($response->json('data'), 'role'));
    }

    public function test_the_application_list_can_show_only_the_trash(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Active']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Deleted'])->delete();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?trashed=only');

        $response->assertOk();
        $this->assertSame(['Deleted'], array_column($response->json('data'), 'role'));
    }

    public function test_the_application_list_can_mix_the_trash_with_the_rest(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Active']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Deleted'])->delete();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?trashed=with');

        $response->assertOk();
        $this->assertSame(2, $response->json('meta.total'));
    }

    public function test_the_export_follows_the_same_trashed_filter(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Active']);
        Application::factory()->for($user)->for($company)->create(['role' => 'Deleted'])->delete();
        Sanctum::actingAs($user);

        $response = $this->get('/api/applications/export?trashed=only');

        $response->assertOk();

        $rows = array_map('str_getcsv', array_filter(explode("\n", $response->streamedContent())));
        $this->assertCount(2, $rows);
        $this->assertSame('Deleted', $rows[1][2]);
    }

    public function test_the_company_list_can_show_only_the_trash(): void
    {
        $user = User::factory()->create();
        Company::factory()->for($user)->create(['name' => 'Active Co']);
        Company::factory()->for($user)->create(['name' => 'Deleted Co'])->delete();
        Sanctum::actingAs($user);

        $only = $this->getJson('/api/companies?trashed=only')->assertOk();
        $this->assertSame(['Deleted Co'], array_column($only->json('data'), 'name'));

        $with = $this->getJson('/api/companies?trashed=with')->assertOk();
        $this->assertCount(2, $with->json('data'));

        $default = $this->getJson('/api/companies')->assertOk();
        $this->assertSame(['Active Co'], array_column($default->json('data'), 'name'));
    }

    public function test_the_trash_of_another_user_stays_hidden(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherCompany = Company::factory()->for($other)->create();
        Application::factory()->for($other)->for($otherCompany)->create(['role' => 'Someone Else'])->delete();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?trashed=with');

        $response->assertOk();
        $this->assertSame(0, $response->json('meta.total'));
    }

    public function test_an_unknown_trashed_value_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/applications?trashed=all')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('trashed');

        $this->getJson('/api/companies?trashed=all')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('trashed');
    }
}
