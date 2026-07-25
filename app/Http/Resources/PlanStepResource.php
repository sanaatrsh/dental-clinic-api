<?php

namespace App\Http\Resources;

use App\Models\PlanStep;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PlanStep
 */
class PlanStepResource extends JsonResource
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
            'treatment_plan_id' => $this->treatment_plan_id,
            'name' => $this->name,
            'tooth' => $this->tooth,
            'step_date' => $this->step_date?->toDateString(),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'description' => $this->description,
            'position' => $this->position,
        ];
    }
}
