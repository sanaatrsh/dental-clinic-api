<?php

use App\Enums\Currency;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Treatment;
use Illuminate\Database\Eloquent\Collection;

it('computes remaining on a treatment', function () {
    $treatment = new Treatment(['cost' => 50000, 'paid' => 20000]);

    expect($treatment->remaining())->toBe(30000.0);
});

it('never returns a negative remaining', function () {
    $treatment = new Treatment(['cost' => 10000, 'paid' => 15000]);

    expect($treatment->remaining())->toBe(0.0);
});

it('computes lab remaining on a treatment', function () {
    $treatment = new Treatment(['lab_cost' => 30000, 'lab_paid' => 12000]);

    expect($treatment->labRemaining())->toBe(18000.0);
});

it('aggregates per-currency totals from treatments and unlinked payments', function () {
    $patient = new Patient(['currency' => Currency::Syp->value]);

    $patient->setRelation('treatments', new Collection([
        new Treatment(['cost' => 100000, 'paid' => 30000, 'currency' => Currency::Syp->value]),
        new Treatment(['cost' => 200, 'paid' => 50, 'currency' => Currency::Usd->value]),
    ]));

    $patient->setRelation('payments', new Collection([
        new Payment(['amount' => 10000, 'currency' => Currency::Syp->value, 'treatment_id' => null]),
    ]));

    $totals = $patient->currencyTotals();

    expect($totals['SYP'])->toBe(['total' => 100000.0, 'paid' => 40000.0, 'remaining' => 60000.0])
        ->and($totals['USD'])->toBe(['total' => 200.0, 'paid' => 50.0, 'remaining' => 150.0]);
});

it('ignores treatment-linked payments to avoid double counting', function () {
    $patient = new Patient(['currency' => Currency::Syp->value]);

    $patient->setRelation('treatments', new Collection([
        new Treatment(['cost' => 100000, 'paid' => 40000, 'currency' => Currency::Syp->value]),
    ]));

    $patient->setRelation('payments', new Collection([
        new Payment(['amount' => 40000, 'currency' => Currency::Syp->value, 'treatment_id' => 5]),
    ]));

    expect($patient->currencyTotals()['SYP']['paid'])->toBe(40000.0);
});
