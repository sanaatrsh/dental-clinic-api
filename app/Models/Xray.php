<?php

namespace App\Models;

use Database\Factories\XrayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['patient_id', 'path', 'original_name'])]
class Xray extends Model
{
    /** @use HasFactory<XrayFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
