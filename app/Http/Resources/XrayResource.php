<?php

namespace App\Http\Resources;

use App\Models\Xray;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Xray
 */
class XrayResource extends JsonResource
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
            'path' => $this->path,
            'url' => $this->url(),
            'original_name' => $this->original_name,
            'created_at' => $this->created_at,
        ];
    }
}
