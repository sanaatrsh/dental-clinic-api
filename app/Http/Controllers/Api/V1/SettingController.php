<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->payload()]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        foreach ($request->validated() as $key => $value) {
            Setting::set($key, $value);
        }

        return response()->json(['data' => $this->payload()]);
    }

    /**
     * @return array<string, string|null>
     */
    private function payload(): array
    {
        return [
            'clinic_name' => Setting::get('clinic_name'),
            'doctor_email' => Setting::get('doctor_email'),
            'theme' => Setting::get('theme', 'light'),
        ];
    }
}
