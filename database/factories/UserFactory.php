<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'city_id' => City::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= 'password',
            'role' => UserRole::CLIENT,
            'is_active' => true,
            'is_verified' => false,
            'is_founder' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'email_verified_at' => null,
        ]);
    }

    public function client(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::CLIENT,
            'is_verified' => true,
        ]);
    }

    public function freelancer(bool $verified = true): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::FREELANCER,
            'is_verified' => $verified,
        ]);
    }

    public function founder(): static
    {
        return $this->client()->state(fn (): array => [
            'is_founder' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
