<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\BillAmountEstimatorInterface;
use App\Contracts\PaidBillHistoryRepositoryInterface;
use App\Enums\BillingType;
use App\Enums\TransactionStatus;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use App\Services\VariableBillAmountEstimator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PaidBillHistoryRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_only_last_three_paid_amounts_before_target_competence_month(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->expense()->create();

        $bill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'billing_type' => BillingType::Variable,
            'default_amount_cents' => 15000,
        ]);

        $otherBill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'billing_type' => BillingType::Variable,
        ]);

        // 4 paid months before 2026-12 (oldest 2026-08 must be excluded by limit=3)
        foreach (['2026-08' => 10000, '2026-09' => 20000, '2026-10' => 30000, '2026-11' => 40000] as $month => $amount) {
            Transaction::factory()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'recurring_bill_id' => $bill->id,
                'amount_cents' => $amount,
                'status' => TransactionStatus::Paid,
                'competence_month' => $month,
                'paid_at' => now(),
            ]);
        }

        // Same or future competence months must be ignored
        foreach (['2026-12' => 99999, '2027-01' => 88888] as $month => $amount) {
            Transaction::factory()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'recurring_bill_id' => $bill->id,
                'amount_cents' => $amount,
                'status' => TransactionStatus::Paid,
                'competence_month' => $month,
                'paid_at' => now(),
            ]);
        }

        // Non-paid transactions must be ignored
        foreach ([TransactionStatus::Pending, TransactionStatus::Estimated] as $status) {
            Transaction::factory()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'recurring_bill_id' => $bill->id,
                'amount_cents' => 77777,
                'status' => $status,
                'competence_month' => '2026-11',
            ]);
        }

        // Paid transaction from another recurring bill must be ignored
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'recurring_bill_id' => $otherBill->id,
            'amount_cents' => 66666,
            'status' => TransactionStatus::Paid,
            'competence_month' => '2026-11',
            'paid_at' => now(),
        ]);

        $repository = $this->app->make(PaidBillHistoryRepositoryInterface::class);

        $amounts = $repository->getLastPaidAmountsCents($bill->id, '2026-12');

        $this->assertSame([40000, 30000, 20000], $amounts);
    }

    public function test_service_container_resolves_estimator_and_calculates_average_from_database(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->expense()->create();
        $bill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'billing_type' => BillingType::Variable,
            'default_amount_cents' => 15000,
        ]);

        foreach (['2026-09' => 20000, '2026-10' => 30000, '2026-11' => 40000] as $month => $amount) {
            Transaction::factory()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'recurring_bill_id' => $bill->id,
                'amount_cents' => $amount,
                'status' => TransactionStatus::Paid,
                'competence_month' => $month,
                'paid_at' => now(),
            ]);
        }

        $estimator = $this->app->make(BillAmountEstimatorInterface::class);

        $this->assertInstanceOf(VariableBillAmountEstimator::class, $estimator);
        $this->assertSame(30000, $estimator->estimateCents($bill, '2026-12'));
    }
}
