<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\BillAmountEstimatorInterface;
use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\RecurringBill;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class GenerateMonthlyRecurringTransactionsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $userId,
        public readonly string $competenceMonth,
    ) {}

    public function handle(BillAmountEstimatorInterface $estimator): void
    {
        $monthStart = CarbonImmutable::createFromFormat('!Y-m', $this->competenceMonth)->startOfMonth();

        $activeBills = RecurringBill::query()
            ->where('user_id', $this->userId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        foreach ($activeBills as $bill) {
            $dueDay = min($bill->due_day, $monthStart->daysInMonth);
            $dueDate = $monthStart->setDay($dueDay)->toDateString();

            $amountCents = $estimator->estimateCents($bill, $this->competenceMonth);
            $status = $bill->billing_type === BillingType::Fixed
                ? TransactionStatus::Pending
                : TransactionStatus::Estimated;

            Transaction::firstOrCreate(
                [
                    'user_id' => $this->userId,
                    'recurring_bill_id' => $bill->id,
                    'competence_month' => $this->competenceMonth,
                ],
                [
                    'category_id' => $bill->category_id,
                    'type' => TransactionType::Expense,
                    'payment_method' => PaymentMethod::Pix,
                    'description' => $bill->name,
                    'amount_cents' => $amountCents,
                    'status' => $status,
                    'due_date' => $dueDate,
                    'paid_at' => null,
                ],
            );
        }
    }
}
