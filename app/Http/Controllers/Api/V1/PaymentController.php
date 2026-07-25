<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Treatment;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Patient $patient): AnonymousResourceCollection
    {
        return PaymentResource::collection($patient->payments()->latest('paid_at')->get());
    }

    public function store(StorePaymentRequest $request, Patient $patient): PaymentResource
    {
        $payment = DB::transaction(function () use ($request, $patient): Payment {
            $data = $request->validated();
            $data['paid_at'] ??= now()->toDateString();
            $data['currency'] ??= $patient->currency?->value;

            $payment = $patient->payments()->create($data);

            if ($payment->treatment_id !== null) {
                $treatment = Treatment::query()->findOrFail($payment->treatment_id);
                $treatment->paid = (float) $treatment->paid + (float) $payment->amount;
                $treatment->save();
            }

            return $payment;
        });

        return new PaymentResource($payment);
    }

    public function destroy(Payment $payment): Response
    {
        DB::transaction(function () use ($payment): void {
            if ($payment->treatment_id !== null) {
                $treatment = Treatment::query()->find($payment->treatment_id);
                if ($treatment !== null) {
                    $treatment->paid = max(0, (float) $treatment->paid - (float) $payment->amount);
                    $treatment->save();
                }
            }

            $payment->delete();
        });

        return response()->noContent();
    }
}
