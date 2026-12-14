<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\MonthlySummaryData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MonthlySummaryData */
class MonthlySummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'competence_month' => $this->competenceMonth,
            'total_income_cents' => $this->totalIncomeCents,
            'total_fixed_committed_cents' => $this->totalFixedCommittedCents,
            'total_variable_estimated_cents' => $this->totalVariableEstimatedCents,
            'total_immediate_expenses_cents' => $this->totalImmediateExpensesCents,
            'total_credit_invoice_cents' => $this->totalCreditInvoiceCents,
            'total_projected_expenses_cents' => $this->totalProjectedExpensesCents,
            'projected_balance_cents' => $this->projectedBalanceCents,
        ];
    }
}
