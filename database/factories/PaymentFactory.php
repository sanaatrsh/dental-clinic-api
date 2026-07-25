<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'treatment_id' => null,
            'amount' => fake()->numberBetween(5, 200) * 1000,
            'currency' => Currency::Syp,
            'paid_at' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'note' => fake()->optional()->sentence(),
        ];
    }
}
