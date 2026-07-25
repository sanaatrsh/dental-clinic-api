<?php

namespace App\Models;

use App\Enums\Currency;
use Database\Factories\TreatmentPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'legacy_id', 'patient_id', 'doctor', 'diagnosis', 'instructions',
    'total_cost', 'currency', 'duration', 'plan_date',
])]
class TreatmentPlan extends Model
{
    /** @use HasFactory<TreatmentPlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_cost' => 'decimal:2',
            'currency' => Currency::class,
            'plan_date' => 'date',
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
     * @return HasMany<PlanStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(PlanStep::class)->orderBy('position');
    }
}
