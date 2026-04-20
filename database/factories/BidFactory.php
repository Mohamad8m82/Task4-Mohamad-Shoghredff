<?php

namespace Database\Factories;

use App\Enums\BidStatus;
use App\Models\Bid;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bid>
 */
class BidFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'freelancer_id' => User::factory()->freelancer(),
            'proposed_amount' => fake()->randomFloat(2, 50, 4000),
            'cover_letter' => fake()->paragraphs(2, true),
            'delivery_days' => fake()->numberBetween(3, 30),
            'status' => BidStatus::PENDING,
            'accepted_at' => null,
            'rejected_at' => null,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (): array => [
            'status' => BidStatus::ACCEPTED,
            'accepted_at' => now(),
            'rejected_at' => null,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => BidStatus::REJECTED,
            'accepted_at' => null,
            'rejected_at' => now(),
        ]);
    }
}
