<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Treatment;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    public function summary(): JsonResponse
    {
        return response()->json([
            'data' => [
                'totals' => [
                    'patients' => Patient::query()->count(),
                    'treatments' => Treatment::query()->count(),
                    'appointments' => Appointment::query()->count(),
                ],
                'revenue_by_month' => $this->revenueByMonth(),
                'new_patients_by_month' => $this->newPatientsByMonth(),
                'treatments_by_type' => $this->treatmentsByType(),
                'gender_split' => $this->genderSplit(),
                'pending_payments' => $this->pendingPayments(),
            ],
        ]);
    }

    /**
     * @return array<int, array{month: string, currency: string, total: float}>
     */
    private function revenueByMonth(): array
    {
        return Payment::query()
            ->selectRaw("strftime('%Y-%m', paid_at) as month, currency, SUM(amount) as total")
            ->where('paid_at', '>=', now()->subMonths(11)->startOfMonth())
            ->groupBy('month', 'currency')
            ->orderBy('month')
            ->get()
            ->map(fn ($row): array => [
                'month' => $row->month,
                'currency' => $row->currency->value,
                'total' => (float) $row->total,
            ])
            ->all();
    }

    /**
     * @return array<int, array{month: string, count: int}>
     */
    private function newPatientsByMonth(): array
    {
        return Patient::query()
            ->selectRaw("strftime('%Y-%m', created_at) as month, COUNT(*) as count")
            ->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(fn ($row): array => ['month' => $row->month, 'count' => (int) $row->count])
            ->all();
    }

    /**
     * @return array<int, array{name: string, count: int}>
     */
    private function treatmentsByType(): array
    {
        return Treatment::query()
            ->selectRaw('name, COUNT(*) as count')
            ->groupBy('name')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($row): array => ['name' => $row->name, 'count' => (int) $row->count])
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function genderSplit(): array
    {
        $counts = Patient::query()
            ->selectRaw('gender, COUNT(*) as count')
            ->groupBy('gender')
            ->pluck('count', 'gender');

        return [
            'male' => (int) ($counts['male'] ?? 0),
            'female' => (int) ($counts['female'] ?? 0),
        ];
    }

    /**
     * @return array<int, array{patient_id: int, name: string, phone: string, currency_totals: array<string, array{total: float, paid: float, remaining: float}>}>
     */
    private function pendingPayments(): array
    {
        return Patient::query()
            ->with(['treatments', 'payments'])
            ->get()
            ->map(function (Patient $patient): ?array {
                $totals = array_filter(
                    $patient->currencyTotals(),
                    fn (array $bucket): bool => $bucket['remaining'] > 0,
                );

                if ($totals === []) {
                    return null;
                }

                return [
                    'patient_id' => $patient->id,
                    'name' => $patient->fullName(),
                    'phone' => $patient->phone,
                    'currency_totals' => $totals,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
