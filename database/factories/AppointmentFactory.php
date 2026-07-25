<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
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
            'type' => fake()->randomElement(['فحص', 'حشو', 'خلع', 'تنظيف', 'مراجعة']),
            'appointment_date' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'appointment_time' => fake()->randomElement(['09:00', '10:30', '12:00', '14:00', '16:30']),
            'duration' => fake()->randomElement([15, 30, 45, 60]),
            'notes' => fake()->optional()->sentence(),
            'status' => AppointmentStatus::Pending,
        ];
    }
}
