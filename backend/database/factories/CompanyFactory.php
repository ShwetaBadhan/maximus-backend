<?php

namespace Database\Factories;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'website' => fake()->url(),
            'email' => fake()->unique()->companyEmail(),
            'contact_number' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'short_introduction' => fake()->paragraph(),
            'status' => CompanyStatus::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CompanyStatus::Inactive,
        ]);
    }
}
