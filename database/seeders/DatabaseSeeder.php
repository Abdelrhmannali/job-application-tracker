<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewType;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a demo account with a small, realistic pipeline.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
        ]);

        $companies = collect([
            ['name' => 'Acme Corp', 'website' => 'https://acme.example.com', 'location' => 'Remote'],
            ['name' => 'Globex', 'website' => 'https://globex.example.com', 'location' => 'Cairo, EG'],
            ['name' => 'Initech', 'website' => 'https://initech.example.com', 'location' => 'Dubai, AE'],
        ])->map(fn (array $attributes) => Company::factory()->for($user)->create($attributes));

        $application = Application::factory()->for($user)->create([
            'company_id' => $companies[0]->id,
            'role' => 'Backend Engineer',
            'status' => ApplicationStatus::Interview,
            'source' => 'linkedin',
            'job_url' => 'https://acme.example.com/jobs/42',
            'location' => 'Remote',
            'salary_min' => 60000,
            'salary_max' => 85000,
            'applied_at' => now()->subWeeks(3)->toDateString(),
            'notes' => 'Referred by a former colleague.',
        ]);

        Application::factory()->for($user)->create([
            'company_id' => $companies[1]->id,
            'role' => 'Laravel Developer',
            'status' => ApplicationStatus::Applied,
            'source' => 'company_site',
            'job_url' => null,
            'applied_at' => now()->subDays(6)->toDateString(),
        ]);

        Application::factory()->for($user)->create([
            'company_id' => $companies[2]->id,
            'role' => 'Platform Engineer',
            'status' => ApplicationStatus::Rejected,
            'source' => 'job_board',
            'job_url' => null,
            'applied_at' => now()->subMonth()->toDateString(),
        ]);

        $application->interviews()->create([
            'type' => InterviewType::Phone,
            'scheduled_at' => now()->addDays(2)->setTime(11, 0),
            'duration_minutes' => 30,
            'location' => 'Google Meet',
            'notes' => 'Intro call with the engineering manager.',
        ]);

        $application->interviews()->create([
            'type' => InterviewType::Technical,
            'scheduled_at' => now()->addDays(7)->setTime(14, 0),
            'duration_minutes' => 90,
            'location' => 'On site',
            'notes' => 'Pair programming session and system design.',
        ]);
    }
}
