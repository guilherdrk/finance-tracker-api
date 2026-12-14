<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\MonthlySummaryData;
use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use Illuminate\Support\Facades\DB;

final class MonthlySummaryService
{
    public function summarize(int $userId, string $competenceMonth): MonthlySummaryData
    {
        $row = DB::table('transactions')
            ->leftJoin('recurring_bills', 'recurring_bills.id', '=', 'transactions.recurring_bill_id')
            ->where('transactions.user_id', $userId)
            ->where('transactions.competence_month', $competenceMonth)
            ->selectRaw(
                <<<'SQL'
                COALESCE(SUM(CASE WHEN transactions.type = ? THEN transactions.amount_cents ELSE 0 END), 0) AS total_income_cents,
                COALESCE(SUM(CASE WHEN transactions.type = ? AND transactions.payment_method <> ? AND recurring_bills.billing_type = ? THEN transactions.amount_cents ELSE 0 END), 0) AS total_fixed_committed_cents,
                COALESCE(SUM(CASE WHEN transactions.type = ? AND transactions.payment_method <> ? AND recurring_bills.billing_type = ? THEN transactions.amount_cents ELSE 0 END), 0) AS total_variable_estimated_cents,
                COALESCE(SUM(CASE WHEN transactions.type = ? AND transactions.payment_method <> ? AND recurring_bills.id IS NULL THEN transactions.amount_cents ELSE 0 END), 0) AS total_immediate_expenses_cents,
                COALESCE(SUM(CASE WHEN transactions.type = ? AND transactions.payment_method = ? THEN transactions.amount_cents ELSE 0 END), 0) AS total_credit_invoice_cents
                SQL,
                [
                    TransactionType::Income->value,
                    TransactionType::Expense->value,
                    PaymentMethod::Credit->value,
                    BillingType::Fixed->value,
                    TransactionType::Expense->value,
                    PaymentMethod::Credit->value,
                    BillingType::Variable->value,
                    TransactionType::Expense->value,
                    PaymentMethod::Credit->value,
                    TransactionType::Expense->value,
                    PaymentMethod::Credit->value,
                ],
            )
            ->first();

        $totalIncomeCents = (int) ($row->total_income_cents ?? 0);
        $totalFixedCommittedCents = (int) ($row->total_fixed_committed_cents ?? 0);
        $totalVariableEstimatedCents = (int) ($row->total_variable_estimated_cents ?? 0);
        $totalImmediateExpensesCents = (int) ($row->total_immediate_expenses_cents ?? 0);
        $totalCreditInvoiceCents = (int) ($row->total_credit_invoice_cents ?? 0);

        $totalProjectedExpensesCents = $totalFixedCommittedCents
            + $totalVariableEstimatedCents
            + $totalImmediateExpensesCents
            + $totalCreditInvoiceCents;

        $projectedBalanceCents = $totalIncomeCents - $totalProjectedExpensesCents;

        return new MonthlySummaryData(
            competenceMonth: $competenceMonth,
            totalIncomeCents: $totalIncomeCents,
            totalFixedCommittedCents: $totalFixedCommittedCents,
            totalVariableEstimatedCents: $totalVariableEstimatedCents,
            totalImmediateExpensesCents: $totalImmediateExpensesCents,
            totalCreditInvoiceCents: $totalCreditInvoiceCents,
            totalProjectedExpensesCents: $totalProjectedExpensesCents,
            projectedBalanceCents: $projectedBalanceCents,
        );
    }
}
