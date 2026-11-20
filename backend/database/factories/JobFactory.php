<?php

namespace Database\Factories;

use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->jobTitle();

        return [
            'company_id' => Company::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1000, 9999),
            'location' => fake()->city().', '.fake()->country(),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'responsibilities' => '<ul><li>'.fake()->sentence().'</li></ul>',
            'requirements' => '<ul><li>'.fake()->sentence().'</li></ul>',
            'salary_min' => fake()->numberBetween(3000, 8000),
            'salary_max' => fake()->numberBetween(9000, 15000),
            'salary_currency' => 'USD',
            'salary_period' => 'month',
            'status' => JobStatus::Draft,
            'created_by' => User::factory(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => JobStatus::Published,
            'published_at' => now(),
        ]);
    }
}
