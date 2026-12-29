<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListQueryIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_filters_have_supporting_indexes(): void
    {
        $this->assertTrue($this->hasIndex('applications', ['user_id', 'follow_up_date']));
        $this->assertTrue($this->hasIndex('applications', ['user_id', 'created_at']));
        $this->assertTrue($this->hasIndex('companies', ['user_id', 'created_at']));
        $this->assertTrue($this->hasIndex('interviews', ['completed', 'scheduled_at']));
    }

    public function test_the_date_filters_do_not_wrap_columns_in_a_date_function(): void
    {
        $sql = Application::query()
            ->filter([
                'applied_from' => '2026-02-01',
                'applied_to' => '2026-02-28',
                'follow_up' => 'due',
            ])
            ->toSql();

        $this->assertStringNotContainsString('date(', $sql);
        $this->assertStringContainsString('"applied_at" >=', $sql);
        $this->assertStringContainsString('"applied_at" <', $sql);
        $this->assertStringContainsString('"follow_up_date" >=', $sql);
    }

    public function test_the_applied_date_filters_include_both_boundaries(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create();
        Application::factory()->for($user)->for($company)->create(['role' => 'Before', 'applied_at' => '2026-02-09']);
        Application::factory()->for($user)->for($company)->create(['role' => 'On The Day', 'applied_at' => '2026-02-10']);
        Application::factory()->for($user)->for($company)->create(['role' => 'After', 'applied_at' => '2026-02-11']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/applications?applied_from=2026-02-10&applied_to=2026-02-10');

        $response->assertOk();
        $this->assertSame(['On The Day'], array_column($response->json('data'), 'role'));
    }

    public function test_the_index_migration_rolls_back_and_reapplies(): void
    {
        $migration = require database_path('migrations/2026_12_28_000001_add_indexes_for_list_filters.php');

        $this->assertTrue($this->hasIndex('applications', ['user_id', 'follow_up_date']));
        $this->assertTrue($this->hasIndex('companies', ['user_id', 'created_at']));

        $migration->down();

        $this->assertFalse($this->hasIndex('applications', ['user_id', 'follow_up_date']));
        $this->assertFalse($this->hasIndex('applications', ['user_id', 'created_at']));
        $this->assertFalse($this->hasIndex('companies', ['user_id', 'created_at']));
        $this->assertFalse($this->hasIndex('interviews', ['completed', 'scheduled_at']));

        $migration->up();

        $this->assertTrue($this->hasIndex('applications', ['user_id', 'follow_up_date']));
        $this->assertTrue($this->hasIndex('interviews', ['completed', 'scheduled_at']));
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function hasIndex(string $table, array $columns): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['columns'] === $columns) {
                return true;
            }
        }

        return false;
    }
}
