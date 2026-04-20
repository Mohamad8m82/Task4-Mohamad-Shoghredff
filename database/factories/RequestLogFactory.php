<?php

namespace Database\Factories;

use App\Models\RequestLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequestLog>
 */
class RequestLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'method' => fake()->randomElement(['GET', 'POST', 'PATCH', 'PUT']),
            'path' => 'api/'.fake()->slug(),
            'route_name' => fake()->slug(),
            'ip_address' => fake()->ipv4(),
            'response_status' => fake()->randomElement([200, 201, 403, 422]),
            'duration_ms' => fake()->numberBetween(10, 900),
            'requested_at' => now(),
            'user_agent' => fake()->userAgent(),
        ];
    }
}
