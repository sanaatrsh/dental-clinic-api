<?php

namespace App\Models;

use App\Enums\Currency;
use Database\Factories\TreatmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'legacy_id', 'patient_id', 'name', 'treatment_date', 'tooth', 'cost',
    'paid', 'currency', 'notes', 'has_lab', 'lab_cost', 'lab_paid',
    'lab_currency', 'lab_details',
])]
class Treatment extends Model
{
    /** @use HasFactory<TreatmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'treatment_date' => 'date',
            'cost' => 'decimal:2',
            'paid' => 'decimal:2',
            'currency' => Currency::class,
            'has_lab' => 'boolean',
            'lab_cost' => 'decimal:2',
            'lab_paid' => 'decimal:2',
            'lab_currency' => Currency::class,
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<LabPayment, $this>
     */
    public function labPayments(): HasMany
    {
        return $this->hasMany(LabPayment::class);
    }

    public function remaining(): float
    {
        return max(0, (float) $this->cost - (float) $this->paid);
    }

    public function labRemaining(): float
    {
        return max(0, (float) $this->lab_cost - (float) $this->lab_paid);
    }
}
