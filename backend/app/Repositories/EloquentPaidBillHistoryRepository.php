<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\PaidBillHistoryRepositoryInterface;
use App\Enums\TransactionStatus;
use App\Models\Transaction;

final class EloquentPaidBillHistoryRepository implements PaidBillHistoryRepositoryInterface
{
    /**
     * @return list<int>
     */
    public function getLastPaidAmountsCents(
        int $recurringBillId,
        string $beforeCompetenceMonth,
        int $limit = 3,
    ): array {
        return Transaction::query()
            ->where('recurring_bill_id', $recurringBillId)
            ->where('status', TransactionStatus::Paid->value)
            ->where('competence_month', '<', $beforeCompetenceMonth)
            ->orderByDesc('competence_month')
            ->orderByDesc('id')
            ->limit($limit)
            ->pluck('amount_cents')
            ->map(static fn (int|string $amount): int => (int) $amount)
            ->values()
            ->all();
    }
}
