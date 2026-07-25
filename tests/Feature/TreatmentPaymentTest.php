<?php

use App\Models\Patient;
use App\Models\Treatment;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('creates a treatment for a patient and computes remaining', function () {
    $patient = Patient::factory()->create(['currency' => 'SYP']);

    $this->postJson("/api/v1/patients/{$patient->id}/treatments", [
        'name' => 'حشو',
        'cost' => 50000,
        'paid' => 20000,
        'currency' => 'SYP',
    ])
        ->assertCreated()
        ->assertJsonPath('data.remaining', 30000);
});

it('records a linked payment which increases the treatment paid amount', function () {
    $patient = Patient::factory()->create(['currency' => 'SYP']);
    $treatment = Treatment::factory()->for($patient)->create([
        'cost' => 100000,
        'paid' => 0,
        'currency' => 'SYP',
    ]);

    $this->postJson("/api/v1/patients/{$patient->id}/payments", [
        'treatment_id' => $treatment->id,
        'amount' => 40000,
        'currency' => 'SYP',
    ])->assertCreated();

    expect((float) $treatment->fresh()->paid)->toBe(40000.0);
});

it('rejects a linked payment for a treatment of another patient', function () {
    $patient = Patient::factory()->create();
    $otherTreatment = Treatment::factory()->create();

    $this->postJson("/api/v1/patients/{$patient->id}/payments", [
        'treatment_id' => $otherTreatment->id,
        'amount' => 1000,
    ])->assertUnprocessable()->assertJsonValidationErrorFor('treatment_id');
});

it('computes multi-currency totals on the patient resource', function () {
    $patient = Patient::factory()->create(['currency' => 'SYP']);
    Treatment::factory()->for($patient)->create(['cost' => 100000, 'paid' => 30000, 'currency' => 'SYP']);
    Treatment::factory()->for($patient)->create(['cost' => 200, 'paid' => 50, 'currency' => 'USD']);

    $this->getJson("/api/v1/patients/{$patient->id}")
        ->assertSuccessful()
        ->assertJsonPath('data.currency_totals.SYP.remaining', 70000)
        ->assertJsonPath('data.currency_totals.USD.remaining', 150);
});

it('adds a lab payment which increases lab paid', function () {
    $patient = Patient::factory()->create();
    $treatment = Treatment::factory()->for($patient)->create([
        'has_lab' => true,
        'lab_cost' => 30000,
        'lab_paid' => 0,
        'lab_currency' => 'SYP',
    ]);

    $this->postJson("/api/v1/treatments/{$treatment->id}/lab-payments", [
        'amount' => 12000,
        'currency' => 'SYP',
    ])
        ->assertCreated()
        ->assertJsonPath('data.amount', 12000);

    expect((float) $treatment->fresh()->lab_paid)->toBe(12000.0);
});
