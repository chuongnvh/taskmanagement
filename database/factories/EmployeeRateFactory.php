<?php

namespace Database\Factories;

use App\Models\EmployeeRate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeRate>
 */
class EmployeeRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => fn () => User::factory(),
            'hourly_rate' => 200000,
            'effective_from' => '2026-01-01',
            'effective_to' => null,
        ];
    }
}
