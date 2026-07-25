<?php

use App\Models\Patient;
use App\Models\Payment;
use App\Models\Treatment;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('returns an analytics summary', function () {
    $patient = Patient::factory()->create(['gender' => 'female', 'currency' => 'SYP']);
    Treatment::factory()->for($patient)->create(['name' => 'حشو', 'cost' => 100000, 'paid' => 30000, 'currency' => 'SYP']);
    Payment::factory()->for($patient)->create(['amount' => 30000, 'currency' => 'SYP', 'paid_at' => now()]);

    $this->getJson('/api/v1/analytics/summary')
        ->assertSuccessful()
        ->assertJsonPath('data.totals.patients', 1)
        ->assertJsonPath('data.gender_split.female', 1)
        ->assertJsonStructure([
            'data' => ['totals', 'revenue_by_month', 'new_patients_by_month', 'treatments_by_type', 'gender_split', 'pending_payments'],
        ]);
});

it('reads and updates settings', function () {
    $this->getJson('/api/v1/settings')
        ->assertSuccessful()
        ->assertJsonPath('data.theme', 'light');

    $this->putJson('/api/v1/settings', ['clinic_name' => 'عيادتي', 'theme' => 'dark'])
        ->assertSuccessful()
        ->assertJsonPath('data.clinic_name', 'عيادتي')
        ->assertJsonPath('data.theme', 'dark');

    $this->assertDatabaseHas('settings', ['key' => 'clinic_name', 'value' => 'عيادتي']);
});
