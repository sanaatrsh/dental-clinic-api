<?php

namespace App\Models;

use App\Enums\PlanStepStatus;
use Database\Factories\PlanStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'treatment_plan_id', 'name', 'tooth', 'step_date', 'status',
    'description', 'position',
])]
class PlanStep extends Model
{
    /** @use HasFactory<PlanStepFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step_date' => 'date',
            'status' => PlanStepStatus::class,
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TreatmentPlan, $this>
     */
    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class);
    }
}
