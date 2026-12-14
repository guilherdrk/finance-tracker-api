<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\BillAmountEstimatorInterface;
use App\Enums\BillingType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Jobs\GenerateMonthlyRecurringTransactionsJob;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GenerateMonthlyRecurringTransactionsJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_generates_pending_for_fixed_and_estimated_average_for_variable_bills(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $category = Category::factory()->for($user)->expense()->create();
        $otherCategory = Category::factory()->for($otherUser)->expense()->create();

        $rentBill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Rent',
            'billing_type' => BillingType::Fixed,
            'default_amount_cents' => 150000,
            'due_day' => 5,
            'is_active' => true,
        ]);

        $electricityBill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Electricity',
            'billing_type' => BillingType::Variable,
            'default_amount_cents' => 20000,
            'due_day' => 10,
            'is_active' => true,
        ]);

        foreach (['2026-09' => 18000, '2026-10' => 22000, '2026-11' => 26000] as $month => $amount) {
            Transaction::factory()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'recurring_bill_id' => $electricityBill->id,
                'type' => TransactionType::Expense,
                'amount_cents' => $amount,
                'status' => TransactionStatus::Paid,
                'competence_month' => $month,
                'paid_at' => now(),
            ]);
        }

        $waterBill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Water',
            'billing_type' => BillingType::Variable,
            'default_amount_cents' => 9000,
            'due_day' => 15,
            'is_active' => true,
        ]);

        // Inactive bill and another user's bill must not be generated
        RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Canceled Gym',
            'is_active' => false,
        ]);
        RecurringBill::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $otherCategory->id,
            'name' => 'Other User Rent',
            'is_active' => true,
        ]);

        $job = new GenerateMonthlyRecurringTransactionsJob($user->id, '2026-12');
        $job->handle($this->app->make(BillAmountEstimatorInterface::class));

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'recurring_bill_id' => $rentBill->id,
            'competence_month' => '2026-12',
            'amount_cents' => 150000,
            'status' => TransactionStatus::Pending->value,
            'due_date' => '2026-12-05',
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'recurring_bill_id' => $electricityBill->id,
            'competence_month' => '2026-12',
            'amount_cents' => 22000,
            'status' => TransactionStatus::Estimated->value,
            'due_date' => '2026-12-10',
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'recurring_bill_id' => $waterBill->id,
            'competence_month' => '2026-12',
            'amount_cents' => 9000,
            'status' => TransactionStatus::Estimated->value,
            'due_date' => '2026-12-15',
        ]);

        $this->assertSame(
            3,
            Transaction::query()->where('competence_month', '2026-12')->count(),
        );
    }

    public function test_job_is_idempotent_when_executed_multiple_times(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->expense()->create();
        RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'billing_type' => BillingType::Fixed,
            'default_amount_cents' => 120000,
            'due_day' => 10,
            'is_active' => true,
        ]);

        $estimator = $this->app->make(BillAmountEstimatorInterface::class);
        $job = new GenerateMonthlyRecurringTransactionsJob($user->id, '2026-12');

        $job->handle($estimator);
        $job->handle($estimator);

        $this->assertSame(
            1,
            Transaction::query()->where('competence_month', '2026-12')->count(),
        );
    }

    public function test_job_clamps_due_day_for_shorter_months_like_february(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->expense()->create();
        $bill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'billing_type' => BillingType::Fixed,
            'default_amount_cents' => 80000,
            'due_day' => 31,
            'is_active' => true,
        ]);

        $job = new GenerateMonthlyRecurringTransactionsJob($user->id, '2026-02');
        $job->handle($this->app->make(BillAmountEstimatorInterface::class));

        $this->assertDatabaseHas('transactions', [
            'recurring_bill_id' => $bill->id,
            'competence_month' => '2026-02',
            'due_date' => '2026-02-28',
        ]);
    }
}
