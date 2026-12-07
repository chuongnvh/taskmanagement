<?php

namespace Database\Factories;

use App\Enums\ChangeLevel;
use App\Enums\ProcessSource;
use App\Enums\ProcessStatus;
use App\Enums\ProcessType;
use App\Models\Process;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Process>
 */
class ProcessFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => fn () => Project::factory(),
            'code' => 'v1.'.fake()->unique()->numberBetween(0, 999),
            'name' => fake()->sentence(3),
            'type' => ProcessType::Build,
            'change_level' => ChangeLevel::Minor,
            'source' => ProcessSource::Management,
            'reason' => fake()->sentence(),
            'lead_id' => fn () => User::factory()->pm(),
            'start_date' => now()->subDays(10)->toDateString(),
            'planned_end_date' => now()->addDays(20)->toDateString(),
            'status' => ProcessStatus::Doing,
            'created_by' => fn () => User::factory()->admin(),
        ];
    }

    /** Quá trình đã đóng (chỉ được xem). */
    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => ProcessStatus::Done,
            'locked_at' => now(),
            'actual_end_date' => now()->toDateString(),
        ]);
    }
}
