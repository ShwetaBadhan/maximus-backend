<?php

namespace Database\Factories;

use App\Models\Candidate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Candidate>
 */
class CandidateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'headline' => fake()->jobTitle(),
            'summary' => fake()->paragraph(),
            'location' => fake()->city().', '.fake()->country(),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'profile_completion' => 0,
        ];
    }
}
