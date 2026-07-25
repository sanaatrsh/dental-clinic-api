<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreToothRecordRequest;
use App\Http\Resources\ToothRecordResource;
use App\Models\Patient;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ToothRecordController extends Controller
{
    public function index(Patient $patient): AnonymousResourceCollection
    {
        return ToothRecordResource::collection(
            $patient->toothRecords()->orderBy('tooth_number')->get(),
        );
    }

    /**
     * Upsert a tooth's state, keyed by (patient, tooth_number) — mirrors the
     * frontend dental chart's "set state" behavior.
     */
    public function store(StoreToothRecordRequest $request, Patient $patient): ToothRecordResource
    {
        $data = $request->validated();

        $record = $patient->toothRecords()->updateOrCreate(
            ['tooth_number' => $data['tooth_number']],
            ['state' => $data['state'], 'notes' => $data['notes'] ?? null],
        );

        return new ToothRecordResource($record);
    }

    public function destroy(Patient $patient, int $toothNumber): Response
    {
        $patient->toothRecords()->where('tooth_number', $toothNumber)->delete();

        return response()->noContent();
    }
}
