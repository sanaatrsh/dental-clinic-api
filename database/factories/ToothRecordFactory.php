<?php

namespace Database\Factories;

use App\Enums\ToothState;
use App\Models\Patient;
use App\Models\ToothRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ToothRecord>
 */
class ToothRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'tooth_number' => fake()->randomElement([11, 12, 13, 14, 15, 16, 17, 18, 21, 22, 23, 24, 25, 26, 27, 28, 31, 32, 33, 34, 35, 36, 37, 38, 41, 42, 43, 44, 45, 46, 47, 48]),
            'state' => fake()->randomElement(ToothState::cases()),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
