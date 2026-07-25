<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Patient;
use App\Models\TreatmentPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TreatmentPlan>
 */
class TreatmentPlanFactory extends Factory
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
            'doctor' => fake()->name(),
            'diagnosis' => fake()->sentence(),
            'instructions' => fake()->optional()->sentence(),
            'total_cost' => fake()->numberBetween(50, 1000) * 1000,
            'currency' => Currency::Syp,
            'duration' => fake()->randomElement(['شهر', '3 أشهر', '6 أشهر']),
            'plan_date' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
        ];
    }
}
