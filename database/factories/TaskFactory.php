<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Process;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'process_id' => fn () => Process::factory(),
            'title' => fake()->sentence(4),
            'assignee_id' => fn () => User::factory(),
            'priority' => TaskPriority::Normal,
            'start_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'progress_pct' => 0,
            'status' => TaskStatus::Todo,
            'created_by' => fn () => User::factory()->admin(),
        ];
    }
}
