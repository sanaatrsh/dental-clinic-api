<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\TreatmentPlan;
use Illuminate\Support\Facades\Storage;

class BackupExporter
{
    /**
     * Produce a backup bundle in the frontend's localStorage shape — the inverse
     * of BackupImporter, and compatible with the app's `exportAllJSON()` format.
     * Ids reference each entity's `legacy_id` when present (falling back to the
     * database id) so references stay internally consistent and re-import is
     * idempotent.
     *
     * @return array<string, mixed>
     */
    public function export(): array
    {
        $patients = Patient::query()
            ->with(['treatments.labPayments', 'payments', 'toothRecords', 'xrays'])
            ->orderBy('id')
            ->get()
            ->map(fn (Patient $patient): array => $this->mapPatient($patient))
            ->all();

        $appointments = Appointment::query()
            ->with('patient')
            ->orderBy('appointment_date')
            ->get()
            ->map(fn (Appointment $appointment): array => [
                'id' => $appointment->legacy_id ?? $appointment->id,
                'patientId' => $appointment->patient?->legacy_id ?? $appointment->patient_id,
                'patientName' => $appointment->patient?->fullName(),
                'type' => $appointment->type,
                'date' => $appointment->appointment_date?->toDateString(),
                'time' => $appointment->appointment_time,
                'duration' => $appointment->duration,
                'notes' => $appointment->notes,
                'status' => $appointment->status?->value,
            ])
            ->all();

        $treatmentPlans = TreatmentPlan::query()
            ->with(['patient', 'steps'])
            ->orderBy('plan_date')
            ->get()
            ->map(fn (TreatmentPlan $plan): array => [
                'id' => $plan->legacy_id ?? $plan->id,
                'patientId' => $plan->patient?->legacy_id ?? $plan->patient_id,
                'patientName' => $plan->patient?->fullName(),
                'date' => $plan->plan_date?->toDateString(),
                'doctor' => $plan->doctor,
                'diagnosis' => $plan->diagnosis,
                'instructions' => $plan->instructions,
                'totalCost' => (float) $plan->total_cost,
                'currency' => $plan->currency?->value,
                'duration' => $plan->duration,
                'steps' => $plan->steps->map(fn ($step): array => [
                    'name' => $step->name,
                    'tooth' => $step->tooth,
                    'date' => $step->step_date?->toDateString(),
                    'status' => $step->status?->value,
                    'description' => $step->description,
                ])->all(),
            ])
            ->all();

        return [
            'version' => '3.0',
            'exportDate' => now()->toIso8601String(),
            'totalPatients' => count($patients),
            'totalAppointments' => count($appointments),
            'patients' => $patients,
            'appointments' => $appointments,
            'treatmentPlans' => $treatmentPlans,
            'settings' => [
                'clinicName' => Setting::get('clinic_name', ''),
                'doctorEmail' => Setting::get('doctor_email', ''),
                'theme' => Setting::get('theme', 'light'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPatient(Patient $patient): array
    {
        $dentalChart = [];
        $dentalNotes = [];
        foreach ($patient->toothRecords as $record) {
            $dentalChart[(string) $record->tooth_number] = $record->state?->value;
            if ($record->notes !== null && $record->notes !== '') {
                $dentalNotes[(string) $record->tooth_number] = $record->notes;
            }
        }

        return [
            'id' => $patient->legacy_id ?? $patient->id,
            'firstname' => $patient->firstname,
            'fathername' => $patient->fathername,
            'lastname' => $patient->lastname,
            'gender' => $patient->gender?->value,
            'age' => $patient->age,
            'phone' => $patient->phone,
            'address' => $patient->address,
            'notes' => $patient->notes,
            'healthStatus' => $patient->health_status?->value,
            'disease' => $patient->disease?->value,
            'surgery' => $patient->surgery ? 'yes' : 'no',
            'diseaseNotes' => $patient->disease_notes,
            'currency' => $patient->currency?->value,
            'treatments' => $patient->treatments->map(fn ($treatment): array => [
                'id' => $treatment->legacy_id ?? $treatment->id,
                'name' => $treatment->name,
                'date' => $treatment->treatment_date?->toDateString(),
                'tooth' => $treatment->tooth,
                'cost' => (float) $treatment->cost,
                'paid' => (float) $treatment->paid,
                'currency' => $treatment->currency?->value,
                'notes' => $treatment->notes,
                'hasLab' => $treatment->has_lab,
                'labCost' => (float) $treatment->lab_cost,
                'labPaid' => (float) $treatment->lab_paid,
                'labCurrency' => $treatment->lab_currency?->value,
                'labDetails' => $treatment->lab_details,
                'labPayments' => $treatment->labPayments->map(fn ($labPayment): array => [
                    'amount' => (float) $labPayment->amount,
                    'currency' => $labPayment->currency?->value,
                    'date' => $labPayment->paid_at?->toDateString(),
                    'note' => $labPayment->note,
                ])->all(),
            ])->all(),
            'payments' => $patient->payments->map(fn ($payment): array => [
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency?->value,
                'date' => $payment->paid_at?->toDateString(),
                'note' => $payment->note,
                'treatmentId' => $payment->treatment
                    ? ($payment->treatment->legacy_id ?? $payment->treatment_id)
                    : null,
            ])->all(),
            'dentalChart' => (object) $dentalChart,
            'dentalNotes' => (object) $dentalNotes,
            'xrays' => $patient->xrays->map(fn ($xray): ?string => $this->encodeXray($xray->path))
                ->filter()
                ->values()
                ->all(),
        ];
    }

    private function encodeXray(string $path): ?string
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'application/octet-stream',
        };

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
    }
}
