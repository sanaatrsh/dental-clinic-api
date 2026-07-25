<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\Currency;
use App\Enums\Disease;
use App\Enums\Gender;
use App\Enums\HealthStatus;
use App\Enums\PlanStepStatus;
use App\Enums\ToothState;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\TreatmentPlan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BackupImporter
{
    /**
     * @var array{patients: int, treatments: int, payments: int, lab_payments: int, tooth_records: int, xrays: int, appointments: int, treatment_plans: int}
     */
    private array $counts = [
        'patients' => 0,
        'treatments' => 0,
        'payments' => 0,
        'lab_payments' => 0,
        'tooth_records' => 0,
        'xrays' => 0,
        'appointments' => 0,
        'treatment_plans' => 0,
    ];

    /**
     * Import a decoded backup bundle. Idempotent: entities with a client id are
     * matched by `legacy_id`, and each patient's nested records are rebuilt.
     *
     * @param  array<string, mixed>  $backup
     * @return array<string, int>
     */
    public function import(array $backup): array
    {
        DB::transaction(function () use ($backup): void {
            /** @var array<int, int> $patientIdMap legacy id => new id */
            $patientIdMap = [];

            foreach ($backup['patients'] ?? [] as $rawPatient) {
                $patient = $this->importPatient($rawPatient);
                if (isset($rawPatient['id'])) {
                    $patientIdMap[(int) $rawPatient['id']] = $patient->id;
                }
            }

            foreach ($backup['appointments'] ?? [] as $rawAppointment) {
                $this->importAppointment($rawAppointment, $patientIdMap);
            }

            foreach ($backup['treatmentPlans'] ?? ($backup['treatment_plans'] ?? []) as $rawPlan) {
                $this->importTreatmentPlan($rawPlan, $patientIdMap);
            }

            $this->importSettings($backup['settings'] ?? []);
        });

        return $this->counts;
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function importPatient(array $raw): Patient
    {
        $attributes = [
            'firstname' => $raw['firstname'] ?? '—',
            'fathername' => $raw['fathername'] ?? '—',
            'lastname' => $raw['lastname'] ?? null,
            'gender' => $this->enumValue(Gender::class, $raw['gender'] ?? null),
            'age' => is_numeric($raw['age'] ?? null) ? (int) $raw['age'] : null,
            'phone' => (string) ($raw['phone'] ?? ''),
            'address' => $raw['address'] ?? null,
            'notes' => $raw['notes'] ?? null,
            'health_status' => $this->enumValue(HealthStatus::class, $raw['healthStatus'] ?? null) ?? HealthStatus::Healthy->value,
            'disease' => $this->enumValue(Disease::class, $raw['disease'] ?? null),
            'surgery' => $this->toBool($raw['surgery'] ?? null),
            'disease_notes' => $raw['diseaseNotes'] ?? null,
            'currency' => $this->enumValue(Currency::class, $raw['currency'] ?? null) ?? Currency::Syp->value,
        ];

        $patient = isset($raw['id'])
            ? Patient::updateOrCreate(['legacy_id' => (int) $raw['id']], $attributes)
            : Patient::create($attributes);

        $this->counts['patients']++;

        $patient->treatments()->delete();
        $patient->payments()->delete();
        $patient->toothRecords()->delete();
        $patient->xrays()->delete();

        /** @var array<int, int> $treatmentIdMap legacy id => new id */
        $treatmentIdMap = [];

        foreach ($raw['treatments'] ?? [] as $rawTreatment) {
            $treatment = $patient->treatments()->create([
                'legacy_id' => isset($rawTreatment['id']) ? (int) $rawTreatment['id'] : null,
                'name' => $rawTreatment['name'] ?? '—',
                'treatment_date' => $this->parseDate($rawTreatment['date'] ?? null),
                'tooth' => isset($rawTreatment['tooth']) ? (string) $rawTreatment['tooth'] : null,
                'cost' => $this->toFloat($rawTreatment['cost'] ?? 0),
                'paid' => $this->toFloat($rawTreatment['paid'] ?? 0),
                'currency' => $this->enumValue(Currency::class, $rawTreatment['currency'] ?? null) ?? $patient->currency->value,
                'notes' => $rawTreatment['notes'] ?? null,
                'has_lab' => $this->toBool($rawTreatment['hasLab'] ?? null),
                'lab_cost' => $this->toFloat($rawTreatment['labCost'] ?? 0),
                'lab_paid' => $this->toFloat($rawTreatment['labPaid'] ?? 0),
                'lab_currency' => $this->enumValue(Currency::class, $rawTreatment['labCurrency'] ?? null) ?? $patient->currency->value,
                'lab_details' => $rawTreatment['labDetails'] ?? null,
            ]);
            $this->counts['treatments']++;

            if (isset($rawTreatment['id'])) {
                $treatmentIdMap[(int) $rawTreatment['id']] = $treatment->id;
            }

            foreach ($rawTreatment['labPayments'] ?? [] as $rawLabPayment) {
                $treatment->labPayments()->create([
                    'amount' => $this->toFloat($rawLabPayment['amount'] ?? 0),
                    'currency' => $this->enumValue(Currency::class, $rawLabPayment['currency'] ?? null) ?? $treatment->lab_currency->value,
                    'paid_at' => $this->parseDate($rawLabPayment['date'] ?? null) ?? CarbonImmutable::now()->toDateString(),
                    'note' => $rawLabPayment['note'] ?? null,
                ]);
                $this->counts['lab_payments']++;
            }
        }

        foreach ($raw['payments'] ?? [] as $rawPayment) {
            $treatmentLegacyId = $rawPayment['treatmentId'] ?? null;
            $patient->payments()->create([
                'treatment_id' => $treatmentLegacyId !== null ? ($treatmentIdMap[(int) $treatmentLegacyId] ?? null) : null,
                'amount' => $this->toFloat($rawPayment['amount'] ?? 0),
                'currency' => $this->enumValue(Currency::class, $rawPayment['currency'] ?? null) ?? $patient->currency->value,
                'paid_at' => $this->parseDate($rawPayment['date'] ?? null) ?? CarbonImmutable::now()->toDateString(),
                'note' => $rawPayment['note'] ?? null,
            ]);
            $this->counts['payments']++;
        }

        foreach ($raw['dentalChart'] ?? [] as $toothNumber => $state) {
            $stateValue = $this->enumValue(ToothState::class, $state);
            if ($stateValue === null) {
                continue;
            }
            $patient->toothRecords()->create([
                'tooth_number' => (int) $toothNumber,
                'state' => $stateValue,
                'notes' => $raw['dentalNotes'][$toothNumber] ?? null,
            ]);
            $this->counts['tooth_records']++;
        }

        foreach ($raw['xrays'] ?? [] as $index => $dataUrl) {
            $path = $this->storeDataUrl($dataUrl);
            if ($path === null) {
                continue;
            }
            $patient->xrays()->create([
                'path' => $path,
                'original_name' => "xray-{$index}",
            ]);
            $this->counts['xrays']++;
        }

        return $patient;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, int>  $patientIdMap
     */
    private function importAppointment(array $raw, array $patientIdMap): void
    {
        $patientId = isset($raw['patientId']) ? ($patientIdMap[(int) $raw['patientId']] ?? null) : null;
        if ($patientId === null) {
            return;
        }

        $attributes = [
            'patient_id' => $patientId,
            'type' => $raw['type'] ?? '—',
            'appointment_date' => $this->parseDate($raw['date'] ?? null) ?? CarbonImmutable::now()->toDateString(),
            'appointment_time' => (string) ($raw['time'] ?? '09:00'),
            'duration' => is_numeric($raw['duration'] ?? null) ? (int) $raw['duration'] : 30,
            'notes' => $raw['notes'] ?? null,
            'status' => $this->enumValue(AppointmentStatus::class, $raw['status'] ?? null) ?? AppointmentStatus::Pending->value,
        ];

        if (isset($raw['id'])) {
            Appointment::updateOrCreate(['legacy_id' => (int) $raw['id']], $attributes);
        } else {
            Appointment::create($attributes);
        }

        $this->counts['appointments']++;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, int>  $patientIdMap
     */
    private function importTreatmentPlan(array $raw, array $patientIdMap): void
    {
        $patientId = isset($raw['patientId']) ? ($patientIdMap[(int) $raw['patientId']] ?? null) : null;
        if ($patientId === null) {
            return;
        }

        $attributes = [
            'patient_id' => $patientId,
            'doctor' => $raw['doctor'] ?? null,
            'diagnosis' => $raw['diagnosis'] ?? null,
            'instructions' => $raw['instructions'] ?? null,
            'total_cost' => $this->toFloat($raw['totalCost'] ?? 0),
            'currency' => $this->enumValue(Currency::class, $raw['currency'] ?? null) ?? Currency::Syp->value,
            'duration' => isset($raw['duration']) ? (string) $raw['duration'] : null,
            'plan_date' => $this->parseDate($raw['date'] ?? null) ?? CarbonImmutable::now()->toDateString(),
        ];

        $plan = isset($raw['id'])
            ? TreatmentPlan::updateOrCreate(['legacy_id' => (int) $raw['id']], $attributes)
            : TreatmentPlan::create($attributes);

        $plan->steps()->delete();

        foreach (array_values($raw['steps'] ?? []) as $position => $step) {
            $plan->steps()->create([
                'name' => $step['name'] ?? '—',
                'tooth' => isset($step['tooth']) ? (string) $step['tooth'] : null,
                'step_date' => $this->parseDate($step['date'] ?? null),
                'status' => $this->enumValue(PlanStepStatus::class, $step['status'] ?? null) ?? PlanStepStatus::Pending->value,
                'description' => $step['description'] ?? null,
                'position' => $position,
            ]);
        }

        $this->counts['treatment_plans']++;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function importSettings(array $settings): void
    {
        if (isset($settings['clinicName'])) {
            Setting::set('clinic_name', (string) $settings['clinicName']);
        }
        if (isset($settings['doctorEmail'])) {
            Setting::set('doctor_email', (string) $settings['doctorEmail']);
        }
        if (isset($settings['theme'])) {
            Setting::set('theme', (string) $settings['theme']);
        }
    }

    /**
     * @param  class-string<\BackedEnum>  $enum
     */
    private function enumValue(string $enum, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $enum::tryFrom((string) $value)?->value;
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array($value, ['yes', 'true', '1', 1, true], true);
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * Parse ISO or Arabic-locale date strings; returns a Y-m-d string or null.
     */
    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $normalized = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            "\u{200f}" => '', "\u{200e}" => '',
        ]);
        $normalized = trim($normalized);

        foreach (['Y-m-d', 'j/n/Y', 'd/m/Y', 'n/j/Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat($format, $normalized);
                if ($date !== false) {
                    return $date->toDateString();
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        try {
            return CarbonImmutable::parse($normalized)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function storeDataUrl(mixed $dataUrl): ?string
    {
        if (! is_string($dataUrl) || ! Str::startsWith($dataUrl, 'data:')) {
            return null;
        }

        if (! preg_match('/^data:(?<mime>[\w\/\-.+]+);base64,(?<data>.+)$/s', $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches['data'], true);
        if ($binary === false) {
            return null;
        }

        $extension = match ($matches['mime']) {
            'image/png' => 'png',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'bin',
        };

        $path = 'xrays/'.Str::uuid()->toString().'.'.$extension;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
