<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'clinic_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'doctor_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'theme' => ['sometimes', 'nullable', 'in:light,dark'],
        ];
    }
}
