<?php

namespace App\Http\Requests;

use App\Enums\ToothState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreToothRecordRequest extends FormRequest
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
            'tooth_number' => [
                'required',
                'integer',
                Rule::in([
                    11, 12, 13, 14, 15, 16, 17, 18,
                    21, 22, 23, 24, 25, 26, 27, 28,
                    31, 32, 33, 34, 35, 36, 37, 38,
                    41, 42, 43, 44, 45, 46, 47, 48,
                ]),
            ],
            'state' => ['required', Rule::enum(ToothState::class)],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tooth_number.required' => 'رقم السن مطلوب.',
            'tooth_number.in' => 'رقم السن يجب أن يكون رقم FDI صحيح.',
            'state.required' => 'حالة السن مطلوبة.',
        ];
    }
}
