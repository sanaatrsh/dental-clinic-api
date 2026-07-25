<?php

namespace App\Http\Resources;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Patient
 */
class PatientResource extends JsonResource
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
            'legacy_id' => $this->legacy_id,
            'firstname' => $this->firstname,
            'fathername' => $this->fathername,
            'lastname' => $this->lastname,
            'full_name' => $this->fullName(),
            'gender' => $this->gender?->value,
            'age' => $this->age,
            'phone' => $this->phone,
            'address' => $this->address,
            'notes' => $this->notes,
            'health_status' => $this->health_status?->value,
            'disease' => $this->disease?->value,
            'surgery' => $this->surgery,
            'disease_notes' => $this->disease_notes,
            'currency' => $this->currency?->value,
            'treatments' => TreatmentResource::collection($this->whenLoaded('treatments')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'tooth_records' => ToothRecordResource::collection($this->whenLoaded('toothRecords')),
            'xrays' => XrayResource::collection($this->whenLoaded('xrays')),
            'currency_totals' => $this->when(
                $this->relationLoaded('treatments') && $this->relationLoaded('payments'),
                fn (): array => $this->currencyTotals(),
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
