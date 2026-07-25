<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\Disease;
use App\Enums\Gender;
use App\Enums\HealthStatus;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'legacy_id', 'firstname', 'fathername', 'lastname', 'gender', 'age',
    'phone', 'address', 'notes', 'health_status', 'disease', 'surgery',
    'disease_notes', 'currency',
])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'health_status' => HealthStatus::class,
            'disease' => Disease::class,
            'surgery' => 'boolean',
            'currency' => Currency::class,
        ];
    }

    /**
     * @return HasMany<Treatment, $this>
     */
    public function treatments(): HasMany
    {
        return $this->hasMany(Treatment::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<ToothRecord, $this>
     */
    public function toothRecords(): HasMany
    {
        return $this->hasMany(ToothRecord::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<TreatmentPlan, $this>
     */
    public function treatmentPlans(): HasMany
    {
        return $this->hasMany(TreatmentPlan::class);
    }

    /**
     * @return HasMany<Xray, $this>
     */
    public function xrays(): HasMany
    {
        return $this->hasMany(Xray::class);
    }

    public function fullName(): string
    {
        return trim("{$this->firstname} {$this->fathername} {$this->lastname}");
    }

    /**
     * Per-currency totals computed from treatments (cost/paid) plus unlinked
     * payments. Mirrors the frontend `recalcPatientTotals`. Relies on the
     * `treatments` and `payments` relations being loaded to avoid N+1.
     *
     * @return array<string, array{total: float, paid: float, remaining: float}>
     */
    public function currencyTotals(): array
    {
        $byCurrency = [];
        $primary = $this->currency?->value ?? 'SYP';

        foreach ($this->treatments as $treatment) {
            $currency = $treatment->currency?->value ?? $primary;
            $byCurrency[$currency] ??= ['total' => 0.0, 'paid' => 0.0, 'remaining' => 0.0];
            $byCurrency[$currency]['total'] += (float) $treatment->cost;
            $byCurrency[$currency]['paid'] += (float) $treatment->paid;
        }

        foreach ($this->payments as $payment) {
            if ($payment->treatment_id !== null) {
                continue;
            }
            $currency = $payment->currency?->value ?? $primary;
            $byCurrency[$currency] ??= ['total' => 0.0, 'paid' => 0.0, 'remaining' => 0.0];
            $byCurrency[$currency]['paid'] += (float) $payment->amount;
        }

        foreach ($byCurrency as &$bucket) {
            $bucket['remaining'] = max(0.0, $bucket['total'] - $bucket['paid']);
        }

        return $byCurrency;
    }
}
