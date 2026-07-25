<?php

namespace App\Http\Resources;

use App\Models\TreatmentPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TreatmentPlan
 */
class TreatmentPlanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'patient_name' => $this->whenLoaded('patient', fn () => $this->patient->fullName()),
            'doctor' => $this->doctor,
            'diagnosis' => $this->diagnosis,
            'instructions' => $this->instructions,
            'total_cost' => (float) $this->total_cost,
            'currency' => $this->currency?->value,
            'duration' => $this->duration,
            'plan_date' => $this->plan_date?->toDateString(),
            'steps' => PlanStepResource::collection($this->whenLoaded('steps')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
