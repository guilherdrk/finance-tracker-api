<?php

declare(strict_types=1);

namespace App\Contracts;

interface PaidBillHistoryRepositoryInterface
{
    /**
     * @return list<int>
     */
    public function getLastPaidAmountsCents(
        int $recurringBillId,
        string $beforeCompetenceMonth,
        int $limit = 3,
    ): array;
}
