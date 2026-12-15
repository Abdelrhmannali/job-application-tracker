<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_requires_authentication(): void
    {
        $this->getJson('/api/applications/export')->assertUnauthorized();
    }

    public function test_it_exports_the_users_applications_as_csv(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Application::factory()->for($user)->for($company)->create([
            'role' => 'Backend Engineer',
            'status' => ApplicationStatus::Interview,
            'location' => 'Remote',
            'applied_at' => '2026-12-01',
            'follow_up_date' => '2026-12-20',
        ]);
        Sanctum::actingAs($user);

        $response = $this->get('/api/applications/export');

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertDownload('applications-'.now()->format('Y-m-d').'.csv');

        $rows = $this->rows($response->streamedContent());

        $this->assertSame(
            ['ID', 'Company', 'Role', 'Status', 'Status label', 'Source', 'Job URL', 'Location', 'Salary min', 'Salary max', 'Currency', 'Applied at', 'Follow-up date', 'Interviews', 'Notes', 'Created at'],
            $rows[0],
        );
        $this->assertCount(2, $rows);
        $this->assertSame('Acme Corp', $rows[1][1]);
        $this->assertSame('Backend Engineer', $rows[1][2]);
        $this->assertSame('interview', $rows[1][3]);
        $this->assertSame('Interviewing', $rows[1][4]);
        $this->assertSame('Remote', $rows[1][7]);
        $this->assertSame('2026-12-01', $rows[1][11]);
        $this->assertSame('2026-12-20', $rows[1][12]);
        $this->assertSame('0', $rows[1][13]);
    }

    public function test_it_honours_the_same_filters_as_the_list(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Application::factory()->for($user)->for($company)->create([
            'role' => 'Backend Engineer',
            'status' => ApplicationStatus::Interview,
        ]);
        Application::factory()->for($user)->for($company)->create([
            'role' => 'Designer',
            'status' => ApplicationStatus::Applied,
        ]);
        Sanctum::actingAs($user);

        $rows = $this->rows(
            $this->get('/api/applications/export?status=interview')->assertOk()->streamedContent()
        );

        $this->assertCount(2, $rows);
        $this->assertSame('Backend Engineer', $rows[1][2]);
    }

    public function test_it_only_exports_the_users_own_applications(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $otherCompany = Company::factory()->for(User::factory())->create(['name' => 'Globex']);
        Application::factory()->create([
            'company_id' => $otherCompany->id,
            'role' => 'Someone Else',
        ]);

        $rows = $this->rows(
            $this->get('/api/applications/export')->assertOk()->streamedContent()
        );

        $this->assertCount(1, $rows);
    }

    public function test_it_neutralises_cells_that_look_like_spreadsheet_formulas(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        Application::factory()->for($user)->for($company)->create([
            'role' => '=HYPERLINK("http://example.com","click")',
            'notes' => '+1 555 0100',
        ]);
        Sanctum::actingAs($user);

        $rows = $this->rows(
            $this->get('/api/applications/export')->assertOk()->streamedContent()
        );

        $this->assertStringStartsWith("'=", $rows[1][2]);
        $this->assertStringStartsWith("'+", $rows[1][14]);
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    private function rows(string $csv): array
    {
        return array_map(
            fn (string $line) => str_getcsv($line, ',', '"', '\\'),
            array_values(array_filter(explode("\n", trim($csv)), fn (string $line) => $line !== '')),
        );
    }
}
