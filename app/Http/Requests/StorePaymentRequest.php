<?php

namespace App\Http\Requests;

use App\Enums\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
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
            'treatment_id' => [
                'nullable',
                Rule::exists('treatments', 'id')->where(
                    fn ($query) => $query->where('patient_id', $this->route('patient')->id),
                ),
            ],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', Rule::enum(Currency::class)],
            'paid_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'قيمة الدفعة مطلوبة.',
            'treatment_id.exists' => 'المعالجة المحددة لا تخص هذا المريض.',
        ];
    }
}
