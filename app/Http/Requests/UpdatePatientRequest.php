<?php

namespace App\Http\Requests;

use App\Enums\Currency;
use App\Enums\Disease;
use App\Enums\Gender;
use App\Enums\HealthStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientRequest extends FormRequest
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
            'firstname' => ['sometimes', 'required', 'string', 'max:255'],
            'fathername' => ['sometimes', 'required', 'string', 'max:255'],
            'lastname' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'phone' => ['sometimes', 'required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string'],
            'health_status' => ['nullable', Rule::enum(HealthStatus::class)],
            'disease' => ['nullable', Rule::enum(Disease::class)],
            'surgery' => ['nullable', 'boolean'],
            'disease_notes' => ['nullable', 'string'],
            'currency' => ['nullable', Rule::enum(Currency::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'firstname.required' => 'الاسم مطلوب.',
            'fathername.required' => 'اسم الأب مطلوب.',
            'phone.required' => 'رقم الهاتف مطلوب.',
        ];
    }
}
