<?php

namespace Database\Factories;

use App\Enums\InterviewType;
use App\Models\Application;
use App\Models\Interview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interview>
 */
class InterviewFactory extends Factory
{
    protected $model = Interview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'type' => fake()->randomElement(InterviewType::values()),
            'scheduled_at' => fake()->dateTimeBetween('now', '+3 weeks'),
            'duration_minutes' => fake()->randomElement([30, 45, 60]),
            'location' => fake()->randomElement(['Google Meet', 'Zoom', 'On site']),
            'notes' => null,
            'completed' => false,
        ];
    }
}
