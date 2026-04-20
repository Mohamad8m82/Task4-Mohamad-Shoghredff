<?php

namespace Database\Factories;

use App\Enums\AvailabilityStatus;
use App\Models\FreelancerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FreelancerProfile>
 */
class FreelancerProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->freelancer(),
            'bio' => fake()->paragraphs(2, true),
            'hourly_rate' => fake()->randomFloat(2, 15, 120),
            'avatar_path' => null,
            'phone' => '+971'.fake()->unique()->numerify('5########'),
            'availability_status' => fake()->randomElement(AvailabilityStatus::cases()),
            'portfolio_links' => [
                fake()->url(),
                fake()->url(),
            ],
            'skills_summary' => [],
        ];
    }
}
