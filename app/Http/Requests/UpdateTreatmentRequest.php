<?php

namespace App\Http\Requests;

use App\Enums\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTreatmentRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'treatment_date' => ['nullable', 'date'],
            'tooth' => ['nullable', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', Rule::enum(Currency::class)],
            'notes' => ['nullable', 'string'],
            'has_lab' => ['nullable', 'boolean'],
            'lab_cost' => ['nullable', 'numeric', 'min:0'],
            'lab_paid' => ['nullable', 'numeric', 'min:0'],
            'lab_currency' => ['nullable', Rule::enum(Currency::class)],
            'lab_details' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نوع المعالجة مطلوب.',
        ];
    }
}
