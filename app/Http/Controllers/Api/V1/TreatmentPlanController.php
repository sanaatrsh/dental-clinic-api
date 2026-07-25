<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTreatmentPlanRequest;
use App\Http\Requests\UpdateTreatmentPlanRequest;
use App\Http\Resources\TreatmentPlanResource;
use App\Models\TreatmentPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TreatmentPlanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $plans = TreatmentPlan::query()
            ->with(['patient', 'steps'])
            ->when($request->integer('patient_id'), fn ($query, int $id) => $query->where('patient_id', $id))
            ->latest('plan_date')
            ->get();

        return TreatmentPlanResource::collection($plans);
    }

    public function store(StoreTreatmentPlanRequest $request): TreatmentPlanResource
    {
        $plan = DB::transaction(function () use ($request): TreatmentPlan {
            $data = $request->validated();
            $steps = $data['steps'] ?? [];
            unset($data['steps']);

            $plan = TreatmentPlan::create($data);
            $this->syncSteps($plan, $steps);

            return $plan;
        });

        return new TreatmentPlanResource($plan->load(['patient', 'steps']));
    }

    public function show(TreatmentPlan $treatmentPlan): TreatmentPlanResource
    {
        return new TreatmentPlanResource($treatmentPlan->load(['patient', 'steps']));
    }

    public function update(UpdateTreatmentPlanRequest $request, TreatmentPlan $treatmentPlan): TreatmentPlanResource
    {
        DB::transaction(function () use ($request, $treatmentPlan): void {
            $data = $request->validated();
            $hasSteps = array_key_exists('steps', $data);
            $steps = $data['steps'] ?? [];
            unset($data['steps']);

            $treatmentPlan->update($data);

            if ($hasSteps) {
                $treatmentPlan->steps()->delete();
                $this->syncSteps($treatmentPlan, $steps);
            }
        });

        return new TreatmentPlanResource($treatmentPlan->load(['patient', 'steps']));
    }

    public function destroy(TreatmentPlan $treatmentPlan): Response
    {
        $treatmentPlan->delete();

        return response()->noContent();
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     */
    private function syncSteps(TreatmentPlan $plan, array $steps): void
    {
        foreach (array_values($steps) as $position => $step) {
            $plan->steps()->create([
                'name' => $step['name'],
                'tooth' => $step['tooth'] ?? null,
                'step_date' => $step['step_date'] ?? null,
                'status' => $step['status'] ?? 'pending',
                'description' => $step['description'] ?? null,
                'position' => $position,
            ]);
        }
    }
}
