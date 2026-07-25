<?php

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

function sampleBackup(): array
{
    return [
        'version' => '3.0',
        'patients' => [
            [
                'id' => 1706189234567,
                'firstname' => 'سارة',
                'fathername' => 'محمد',
                'lastname' => 'العلي',
                'gender' => 'female',
                'age' => '34',
                'phone' => '0955123456',
                'healthStatus' => 'healthy',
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
                        'hasLab' => true,
                        'labCost' => 10000,
                        'labPaid' => 4000,
                        'labCurrency' => 'SYP',
                        'labPayments' => [
                            ['amount' => 4000, 'currency' => 'SYP', 'date' => '2026-07-02'],
                        ],
                    ],
                ],
                'payments' => [
                    ['amount' => 20000, 'currency' => 'SYP', 'date' => '2026-07-01', 'treatmentId' => 1706189300000],
                ],
                'dentalChart' => ['16' => 'filled', '24' => 'caries'],
                'dentalNotes' => ['16' => 'حشو أملغم'],
            ],
        ],
        'appointments' => [
            [
                'id' => 1706189400000,
                'patientId' => 1706189234567,
                'type' => 'فحص',
                'date' => '2026-08-01',
                'time' => '09:00',
                'duration' => 30,
                'status' => 'pending',
            ],
        ],
        'settings' => [
            'clinicName' => 'عيادة الابتسامة',
            'doctorEmail' => 'doc@clinic.test',
            'theme' => 'dark',
        ],
    ];
}

it('imports a backup bundle', function () {
    $response = $this->postJson('/api/v1/import', ['data' => sampleBackup()]);

    $response->assertSuccessful()
        ->assertJsonPath('imported.patients', 1)
        ->assertJsonPath('imported.treatments', 1)
        ->assertJsonPath('imported.appointments', 1);

    $this->assertDatabaseHas('patients', ['legacy_id' => 1706189234567, 'firstname' => 'سارة']);
    $this->assertDatabaseHas('tooth_records', ['tooth_number' => 16, 'state' => 'filled']);
    $this->assertDatabaseHas('lab_payments', ['amount' => 4000]);
    expect(Setting::get('clinic_name'))->toBe('عيادة الابتسامة');
});

it('is idempotent when re-importing the same backup', function () {
    $this->postJson('/api/v1/import', ['data' => sampleBackup()])->assertSuccessful();
    $this->postJson('/api/v1/import', ['data' => sampleBackup()])->assertSuccessful();

    expect(Patient::count())->toBe(1);
    expect(Appointment::count())->toBe(1);
    $this->assertDatabaseCount('treatments', 1);
    $this->assertDatabaseCount('tooth_records', 2);
});

it('maps the surgery flag and links payments to treatments', function () {
    $this->postJson('/api/v1/import', ['data' => sampleBackup()])->assertSuccessful();

    $patient = Patient::first();
    expect($patient->surgery)->toBeFalse();

    $payment = $patient->payments()->first();
    expect($payment->treatment_id)->not->toBeNull();
});
