<?php

namespace Database\Factories;

use App\Enums\DayType;
use App\Enums\TimeEntryStatus;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Dòng giờ thô: phần tiền để 0, gọi TimeCostCalculator::recalculateDay() để tính.
 *
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'task_id' => fn () => Task::factory(),
            'user_id' => fn (array $a) => Task::find($a['task_id'])->assignee_id,
            'process_id' => fn (array $a) => Task::find($a['task_id'])->process_id,
            'project_id' => fn (array $a) => Task::find($a['task_id'])->process->project_id,
            'work_date' => now()->toDateString(),
            'hours' => 1,
            'day_type' => DayType::Weekday,
            'multiplier' => 1.5,
            'status' => TimeEntryStatus::Submitted,
        ];
    }
}
