<?php

namespace Database\Factories;

use App\Enums\ProjectBudgetType;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $budgetType = fake()->randomElement(ProjectBudgetType::cases());

        return [
            'client_id' => User::factory()->client(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraphs(3, true),
            'budget_type' => $budgetType,
            'fixed_budget' => $budgetType === ProjectBudgetType::FIXED ? fake()->randomFloat(2, 150, 5000) : null,
            'hourly_rate' => $budgetType === ProjectBudgetType::HOURLY ? fake()->randomFloat(2, 15, 150) : null,
            'deadline_at' => fake()->dateTimeBetween('+5 days', '+2 months'),
            'status' => ProjectStatus::OPEN,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (): array => [
            'status' => ProjectStatus::OPEN,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (): array => [
            'status' => ProjectStatus::IN_PROGRESS,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => [
            'status' => ProjectStatus::CLOSED,
        ]);
    }
}
