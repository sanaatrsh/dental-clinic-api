<?php

namespace App\Http\Resources;

use App\Models\Treatment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Treatment
 */
class TreatmentResource extends JsonResource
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
            'name' => $this->name,
            'treatment_date' => $this->treatment_date?->toDateString(),
            'tooth' => $this->tooth,
            'cost' => (float) $this->cost,
            'paid' => (float) $this->paid,
            'remaining' => $this->remaining(),
            'currency' => $this->currency?->value,
            'notes' => $this->notes,
            'has_lab' => $this->has_lab,
            'lab_cost' => (float) $this->lab_cost,
            'lab_paid' => (float) $this->lab_paid,
            'lab_remaining' => $this->labRemaining(),
            'lab_currency' => $this->lab_currency?->value,
            'lab_details' => $this->lab_details,
            'lab_payments' => LabPaymentResource::collection($this->whenLoaded('labPayments')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
