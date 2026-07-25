<?php

use App\Models\Patient;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('lists patients with pagination', function () {
    Patient::factory()->count(3)->create();

    $this->getJson('/api/v1/patients')
        ->assertSuccessful()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure(['data', 'links', 'meta']);
});

it('searches patients by name or phone', function () {
    Patient::factory()->create(['firstname' => 'زيد', 'phone' => '0999111222']);
    Patient::factory()->create(['firstname' => 'خالد', 'phone' => '0955000111']);

    $this->getJson('/api/v1/patients?search=0999')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.firstname', 'زيد');
});

it('creates a patient', function () {
    $response = $this->postJson('/api/v1/patients', [
        'firstname' => 'سارة',
        'fathername' => 'محمد',
        'phone' => '0955123456',
        'gender' => 'female',
        'currency' => 'USD',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.full_name', 'سارة محمد')
        ->assertJsonPath('data.currency', 'USD');

    $this->assertDatabaseHas('patients', ['firstname' => 'سارة', 'phone' => '0955123456']);
});

it('validates required fields when creating a patient', function () {
    $this->postJson('/api/v1/patients', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['firstname', 'fathername', 'phone']);
});

it('rejects an invalid enum value', function () {
    $this->postJson('/api/v1/patients', [
        'firstname' => 'سارة',
        'fathername' => 'محمد',
        'phone' => '0955123456',
        'gender' => 'other',
    ])->assertUnprocessable()->assertJsonValidationErrorFor('gender');
});

it('updates a patient', function () {
    $patient = Patient::factory()->create(['address' => 'حلب']);

    $this->putJson("/api/v1/patients/{$patient->id}", ['address' => 'دمشق'])
        ->assertSuccessful()
        ->assertJsonPath('data.address', 'دمشق');
});

it('deletes a patient', function () {
    $patient = Patient::factory()->create();

    $this->deleteJson("/api/v1/patients/{$patient->id}")->assertNoContent();

    $this->assertDatabaseMissing('patients', ['id' => $patient->id]);
});
