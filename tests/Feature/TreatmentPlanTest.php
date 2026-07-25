<?php

use App\Models\Patient;
use App\Models\TreatmentPlan;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('creates a treatment plan with ordered steps', function () {
    $patient = Patient::factory()->create();

    $response = $this->postJson('/api/v1/treatment-plans', [
        'patient_id' => $patient->id,
        'plan_date' => '2026-07-01',
        'diagnosis' => 'تسوس متعدد',
        'total_cost' => 250000,
        'currency' => 'SYP',
        'steps' => [
            ['name' => 'خلع', 'tooth' => 'السن 16', 'status' => 'done'],
            ['name' => 'زرعة', 'tooth' => 'السن 16'],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonCount(2, 'data.steps')
        ->assertJsonPath('data.steps.0.position', 0)
        ->assertJsonPath('data.steps.0.status', 'done')
        ->assertJsonPath('data.steps.1.position', 1);

    $this->assertDatabaseCount('plan_steps', 2);
});

it('replaces steps on update', function () {
    $patient = Patient::factory()->create();
    $plan = TreatmentPlan::factory()->for($patient)->create();
    $plan->steps()->create(['name' => 'قديم', 'position' => 0]);

    $this->putJson("/api/v1/treatment-plans/{$plan->id}", [
        'steps' => [
            ['name' => 'جديد', 'status' => 'pending'],
        ],
    ])->assertSuccessful()->assertJsonCount(1, 'data.steps')
        ->assertJsonPath('data.steps.0.name', 'جديد');

    $this->assertDatabaseCount('plan_steps', 1);
});

it('validates the plan payload', function () {
    $this->postJson('/api/v1/treatment-plans', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['patient_id', 'plan_date']);
});
