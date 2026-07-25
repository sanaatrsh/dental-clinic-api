<?php

namespace Database\Factories;

use App\Enums\PlanStepStatus;
use App\Models\PlanStep;
use App\Models\TreatmentPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanStep>
 */
class PlanStepFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'treatment_plan_id' => TreatmentPlan::factory(),
            'name' => fake()->randomElement(['حشو', 'خلع', 'تركيب', 'تنظيف']),
            'tooth' => 'السن '.fake()->numberBetween(11, 48),
            'step_date' => fake()->dateTimeBetween('now', '+2 months')->format('Y-m-d'),
            'status' => PlanStepStatus::Pending,
            'description' => fake()->optional()->sentence(),
            'position' => 0,
        ];
    }
}
