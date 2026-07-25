<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportBackupRequest extends FormRequest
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
            'file' => ['required_without:data', 'file', 'mimetypes:application/json,text/plain'],
            'data' => ['required_without:file', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required_without' => 'يرجى رفع ملف النسخة الاحتياطية أو إرسال البيانات.',
            'data.required_without' => 'يرجى إرسال بيانات النسخة الاحتياطية أو رفع ملف.',
        ];
    }
}
