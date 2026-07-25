<?php

namespace App\Http\Requests;

use App\Enums\Currency;
use App\Enums\PlanStepStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTreatmentPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')],
            'doctor' => ['nullable', 'string', 'max:255'],
            'diagnosis' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'total_cost' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', Rule::enum(Currency::class)],
            'duration' => ['nullable', 'string', 'max:255'],
            'plan_date' => ['required', 'date'],
            'steps' => ['nullable', 'array'],
            'steps.*.name' => ['required', 'string', 'max:255'],
            'steps.*.tooth' => ['nullable', 'string', 'max:255'],
            'steps.*.step_date' => ['nullable', 'date'],
            'steps.*.status' => ['nullable', Rule::enum(PlanStepStatus::class)],
            'steps.*.description' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.required' => 'المريض مطلوب.',
            'plan_date.required' => 'تاريخ الخطة مطلوب.',
            'steps.*.name.required' => 'نوع المعالجة في المرحلة مطلوب.',
        ];
    }
}
