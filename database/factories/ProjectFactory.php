<?php

namespace Database\Factories;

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
        $start = fake()->dateTimeBetween('-3 months', 'now');

        return [
            'name' => fake()->sentence(3),
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'description' => fake()->sentence(),
            'client_name' => fake()->company(),
            'created_by' => fn () => User::factory()->admin(),
            'color' => fake()->randomElement(['#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EF4444']),
            'status' => ProjectStatus::Active,
            'start_date' => $start,
            'target_date' => (clone $start)->modify('+4 months'),
            'budget_amount' => 0,
        ];
    }
}
