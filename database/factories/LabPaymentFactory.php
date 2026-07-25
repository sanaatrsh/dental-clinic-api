<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\LabPayment;
use App\Models\Treatment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabPayment>
 */
class LabPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'treatment_id' => Treatment::factory()->state(['has_lab' => true]),
            'amount' => fake()->numberBetween(5, 100) * 1000,
            'currency' => Currency::Syp,
            'paid_at' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'note' => fake()->optional()->sentence(),
        ];
    }
}
