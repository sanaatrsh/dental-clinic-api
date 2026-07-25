<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\Gender;
use App\Enums\HealthStatus;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'firstname' => fake()->firstName(),
            'fathername' => fake()->firstName('male'),
            'lastname' => fake()->lastName(),
            'gender' => fake()->randomElement(Gender::cases()),
            'age' => fake()->numberBetween(5, 90),
            'phone' => fake()->numerify('09########'),
            'address' => fake()->city(),
            'notes' => fake()->optional()->sentence(),
            'health_status' => HealthStatus::Healthy,
            'disease' => null,
            'surgery' => false,
            'disease_notes' => null,
            'currency' => Currency::Syp,
        ];
    }
}
