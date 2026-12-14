<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class MonthlySummaryData
{
    public function __construct(
        public string $competenceMonth,
        public int $totalIncomeCents,
        public int $totalFixedCommittedCents,
        public int $totalVariableEstimatedCents,
        public int $totalImmediateExpensesCents,
        public int $totalCreditInvoiceCents,
        public int $totalProjectedExpensesCents,
        public int $projectedBalanceCents,
    ) {}
}
