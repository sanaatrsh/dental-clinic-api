<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Patient;
use App\Models\Treatment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Treatment>
 */
class TreatmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cost = fake()->numberBetween(10, 500) * 1000;

        return [
            'patient_id' => Patient::factory(),
            'name' => fake()->randomElement(['حشو', 'خلع', 'تنظيف', 'تاج', 'معالجة لبية']),
            'treatment_date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'tooth' => (string) fake()->numberBetween(11, 48),
            'cost' => $cost,
            'paid' => 0,
            'currency' => Currency::Syp,
            'notes' => fake()->optional()->sentence(),
            'has_lab' => false,
            'lab_cost' => 0,
            'lab_paid' => 0,
            'lab_currency' => Currency::Syp,
            'lab_details' => null,
        ];
    }
}
