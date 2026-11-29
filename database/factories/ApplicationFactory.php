<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_id' => Company::factory(),
            'role' => fake()->jobTitle(),
            'status' => ApplicationStatus::Applied,
            'source' => fake()->randomElement(['linkedin', 'referral', 'company_site', 'job_board', 'other']),
            'job_url' => fake()->url(),
            'location' => fake()->randomElement(['Remote', 'Cairo, EG', 'Berlin, DE', 'Dubai, AE']),
            'salary_min' => fake()->numberBetween(30, 60) * 1000,
            'salary_max' => fake()->numberBetween(61, 90) * 1000,
            'currency' => 'USD',
            'applied_at' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'notes' => null,
        ];
    }
}
