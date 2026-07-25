<?php

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('creates an appointment', function () {
    $patient = Patient::factory()->create();

    $this->postJson('/api/v1/appointments', [
        'patient_id' => $patient->id,
        'type' => 'فحص',
        'appointment_date' => '2026-08-01',
        'appointment_time' => '10:30',
        'duration' => 30,
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.patient_name', $patient->fullName());
});

it('filters appointments by status', function () {
    $patient = Patient::factory()->create();
    Appointment::factory()->for($patient)->create(['status' => 'pending']);
    Appointment::factory()->for($patient)->create(['status' => 'completed']);

    $this->getJson('/api/v1/appointments?status=completed')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'completed');
});

it('validates appointment creation', function () {
    $this->postJson('/api/v1/appointments', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['patient_id', 'type', 'appointment_date', 'appointment_time']);
});
