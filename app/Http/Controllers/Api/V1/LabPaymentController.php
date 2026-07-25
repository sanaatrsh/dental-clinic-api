<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabPaymentRequest;
use App\Http\Resources\LabPaymentResource;
use App\Models\LabPayment;
use App\Models\Treatment;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class LabPaymentController extends Controller
{
    public function index(Treatment $treatment): AnonymousResourceCollection
    {
        return LabPaymentResource::collection($treatment->labPayments()->latest('paid_at')->get());
    }

    public function store(StoreLabPaymentRequest $request, Treatment $treatment): LabPaymentResource
    {
        $labPayment = DB::transaction(function () use ($request, $treatment): LabPayment {
            $data = $request->validated();
            $data['paid_at'] ??= now()->toDateString();
            $data['currency'] ??= $treatment->lab_currency?->value;

            $labPayment = $treatment->labPayments()->create($data);

            $treatment->lab_paid = (float) $treatment->lab_paid + (float) $labPayment->amount;
            $treatment->save();

            return $labPayment;
        });

        return new LabPaymentResource($labPayment);
    }

    public function destroy(LabPayment $labPayment): Response
    {
        DB::transaction(function () use ($labPayment): void {
            $treatment = $labPayment->treatment;
            if ($treatment !== null) {
                $treatment->lab_paid = max(0, (float) $treatment->lab_paid - (float) $labPayment->amount);
                $treatment->save();
            }

            $labPayment->delete();
        });

        return response()->noContent();
    }
}
