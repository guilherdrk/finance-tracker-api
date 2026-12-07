<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\RecurringBill;

interface BillAmountEstimatorInterface
{
    public function estimateCents(RecurringBill $bill, string $competenceMonth): int;
}
