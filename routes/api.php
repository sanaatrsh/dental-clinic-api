<?php

use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ExportController;
use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\LabPaymentController;
use App\Http\Controllers\Api\V1\PatientController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\ToothRecordController;
use App\Http\Controllers\Api\V1\TreatmentController;
use App\Http\Controllers\Api\V1\TreatmentPlanController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);

        Route::apiResource('patients', PatientController::class);

        Route::apiResource('patients.treatments', TreatmentController::class)->shallow();
        Route::apiResource('patients.payments', PaymentController::class)
            ->shallow()->only(['index', 'store', 'destroy']);
        Route::apiResource('treatments.lab-payments', LabPaymentController::class)
            ->shallow()->only(['index', 'store', 'destroy']);

        Route::get('patients/{patient}/tooth-records', [ToothRecordController::class, 'index']);
        Route::post('patients/{patient}/tooth-records', [ToothRecordController::class, 'store']);
        Route::delete('patients/{patient}/tooth-records/{toothNumber}', [ToothRecordController::class, 'destroy']);

        Route::apiResource('appointments', AppointmentController::class);
        Route::apiResource('treatment-plans', TreatmentPlanController::class);

        Route::get('analytics/summary', [AnalyticsController::class, 'summary']);

        Route::get('settings', [SettingController::class, 'index']);
        Route::put('settings', [SettingController::class, 'update']);

        Route::post('import', ImportController::class);
        Route::get('export', ExportController::class);
    });
});
