<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\BillAmountEstimatorInterface;
use App\Contracts\PaidBillHistoryRepositoryInterface;
use App\Enums\BillingType;
use App\Models\RecurringBill;

final class VariableBillAmountEstimator implements BillAmountEstimatorInterface
{
    public function __construct(
        private readonly PaidBillHistoryRepositoryInterface $historyRepository,
        private readonly int $monthsWindow = 3,
    ) {}

    public function estimateCents(RecurringBill $bill, string $competenceMonth): int
    {
        if ($bill->billing_type === BillingType::Fixed || $bill->id === null) {
            return $bill->default_amount_cents;
        }

        $paidAmountsCents = $this->historyRepository->getLastPaidAmountsCents(
            recurringBillId: $bill->id,
            beforeCompetenceMonth: $competenceMonth,
            limit: $this->monthsWindow,
        );

        if ($paidAmountsCents === []) {
            return $bill->default_amount_cents;
        }

        return (int) round(array_sum($paidAmountsCents) / count($paidAmountsCents));
    }
}
