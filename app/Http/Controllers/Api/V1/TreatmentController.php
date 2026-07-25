<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTreatmentRequest;
use App\Http\Requests\UpdateTreatmentRequest;
use App\Http\Resources\TreatmentResource;
use App\Models\Patient;
use App\Models\Treatment;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TreatmentController extends Controller
{
    public function index(Patient $patient): AnonymousResourceCollection
    {
        return TreatmentResource::collection(
            $patient->treatments()->with('labPayments')->latest()->get(),
        );
    }

    public function store(StoreTreatmentRequest $request, Patient $patient): TreatmentResource
    {
        $treatment = $patient->treatments()->create($request->validated());

        return new TreatmentResource($treatment->load('labPayments'));
    }

    public function show(Treatment $treatment): TreatmentResource
    {
        return new TreatmentResource($treatment->load('labPayments'));
    }

    public function update(UpdateTreatmentRequest $request, Treatment $treatment): TreatmentResource
    {
        $treatment->update($request->validated());

        return new TreatmentResource($treatment->load('labPayments'));
    }

    public function destroy(Treatment $treatment): Response
    {
        $treatment->delete();

        return response()->noContent();
    }
}
