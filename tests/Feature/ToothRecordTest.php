<?php

use App\Models\Patient;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('upserts a tooth record instead of duplicating', function () {
    $patient = Patient::factory()->create();

    $this->postJson("/api/v1/patients/{$patient->id}/tooth-records", [
        'tooth_number' => 16,
        'state' => 'caries',
    ])->assertCreated()->assertJsonPath('data.state', 'caries');

    $this->postJson("/api/v1/patients/{$patient->id}/tooth-records", [
        'tooth_number' => 16,
        'state' => 'filled',
        'notes' => 'تم الحشو',
    ])->assertOk()->assertJsonPath('data.state', 'filled');

    $this->assertDatabaseCount('tooth_records', 1);
    $this->assertDatabaseHas('tooth_records', [
        'patient_id' => $patient->id,
        'tooth_number' => 16,
        'state' => 'filled',
    ]);
});

it('validates the tooth number and state', function () {
    $patient = Patient::factory()->create();

    $this->postJson("/api/v1/patients/{$patient->id}/tooth-records", [
        'tooth_number' => 99,
        'state' => 'sparkly',
    ])->assertUnprocessable()->assertJsonValidationErrors(['tooth_number', 'state']);
});

it('lists and deletes tooth records', function () {
    $patient = Patient::factory()->create();
    $this->postJson("/api/v1/patients/{$patient->id}/tooth-records", ['tooth_number' => 21, 'state' => 'crown']);

    $this->getJson("/api/v1/patients/{$patient->id}/tooth-records")
        ->assertSuccessful()
        ->assertJsonCount(1, 'data');

    $this->deleteJson("/api/v1/patients/{$patient->id}/tooth-records/21")->assertNoContent();
    $this->assertDatabaseCount('tooth_records', 0);
});
