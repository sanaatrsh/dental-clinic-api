<?php

use App\Models\Patient;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

function exportSampleBackup(): array
{
    return [
        'patients' => [
            [
                'id' => 1706189234567,
                'firstname' => 'سارة',
                'fathername' => 'محمد',
                'gender' => 'female',
                'phone' => '0955123456',
                'surgery' => 'no',
                'currency' => 'SYP',
                'treatments' => [
                    [
                        'id' => 1706189300000,
                        'name' => 'حشو',
                        'date' => '2026-07-01',
                        'tooth' => '16',
                        'cost' => 50000,
                        'paid' => 20000,
                        'currency' => 'SYP',
                    ],
                ],
                'payments' => [
                    ['amount' => 20000, 'currency' => 'SYP', 'date' => '2026-07-01', 'treatmentId' => 1706189300000],
                ],
                'dentalChart' => ['16' => 'filled'],
                'dentalNotes' => ['16' => 'حشو أملغم'],
            ],
        ],
        'appointments' => [
            ['id' => 1706189400000, 'patientId' => 1706189234567, 'type' => 'فحص', 'date' => '2026-08-01', 'time' => '09:00', 'duration' => 30, 'status' => 'pending'],
        ],
        'settings' => ['clinicName' => 'عيادة الابتسامة', 'doctorEmail' => 'doc@clinic.test', 'theme' => 'dark'],
    ];
}

it('exports the backup bundle in the frontend shape', function () {
    $this->postJson('/api/v1/import', ['data' => exportSampleBackup()])->assertSuccessful();

    $response = $this->getJson('/api/v1/export');

    $response->assertSuccessful()
        ->assertJsonPath('patients.0.firstname', 'سارة')
        ->assertJsonPath('patients.0.surgery', 'no')
        ->assertJsonPath('patients.0.healthStatus', 'healthy')
        ->assertJsonPath('patients.0.treatments.0.name', 'حشو')
        ->assertJsonPath('patients.0.treatments.0.hasLab', false)
        ->assertJsonPath('patients.0.dentalChart.16', 'filled')
        ->assertJsonPath('appointments.0.type', 'فحص')
        ->assertJsonPath('settings.clinicName', 'عيادة الابتسامة');
});

it('round-trips through import → export → import without duplicating', function () {
    $this->postJson('/api/v1/import', ['data' => exportSampleBackup()])->assertSuccessful();

    $bundle = $this->getJson('/api/v1/export')->json();

    $this->postJson('/api/v1/import', ['data' => $bundle])->assertSuccessful();

    expect(Patient::count())->toBe(1);
    $this->assertDatabaseCount('treatments', 1);
    $this->assertDatabaseCount('appointments', 1);
    $this->assertDatabaseCount('tooth_records', 1);
});
