<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Jobs\GenerateMonthlyRecurringTransactionsJob;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MonthlySummaryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_summary_endpoints(): void
    {
        $this->getJson('/api/summary?competence_month=2026-12')->assertUnauthorized();
        $this->postJson('/api/summary/generate', ['competence_month' => '2026-12'])->assertUnauthorized();
    }

    public function test_summary_requires_valid_competence_month_format(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/summary')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['competence_month']);

        $this->getJson('/api/summary?competence_month=2026/12')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['competence_month']);
    }

    public function test_generate_endpoint_dispatches_job_to_queue_and_returns_accepted(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/summary/generate', ['competence_month' => '2026-12'])
            ->assertAccepted()
            ->assertJsonPath('competence_month', '2026-12');

        Queue::assertPushed(
            GenerateMonthlyRecurringTransactionsJob::class,
            static fn (GenerateMonthlyRecurringTransactionsJob $job): bool => $job->userId === $user->id
                && $job->competenceMonth === '2026-12',
        );
    }

    public function test_summary_returns_consolidated_monthly_forecast_isolated_per_user_and_month(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $incomeCategory = Category::factory()->for($user)->income()->create();
        $expenseCategory = Category::factory()->for($user)->expense()->create();
        $otherCategory = Category::factory()->for($otherUser)->expense()->create();

        $fixedBill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'billing_type' => BillingType::Fixed,
        ]);

        $variableBill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'billing_type' => BillingType::Variable,
        ]);

        // Income: R$ 5.000,00
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $incomeCategory->id,
            'type' => TransactionType::Income,
            'payment_method' => PaymentMethod::Pix,
            'amount_cents' => 500000,
            'status' => TransactionStatus::Paid,
            'competence_month' => '2026-12',
            'paid_at' => now(),
        ]);

        // Fixed committed bill: R$ 1.500,00
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'recurring_bill_id' => $fixedBill->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Pix,
            'amount_cents' => 150000,
            'status' => TransactionStatus::Pending,
            'competence_month' => '2026-12',
        ]);

        // Variable estimated bill: R$ 220,00
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'recurring_bill_id' => $variableBill->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Pix,
            'amount_cents' => 22000,
            'status' => TransactionStatus::Estimated,
            'competence_month' => '2026-12',
        ]);

        // Immediate expenses (debit + pix): R$ 450,00 + R$ 50,00 = R$ 500,00
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Debit,
            'amount_cents' => 45000,
            'status' => TransactionStatus::Paid,
            'competence_month' => '2026-12',
            'paid_at' => now(),
        ]);
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Pix,
            'amount_cents' => 5000,
            'status' => TransactionStatus::Paid,
            'competence_month' => '2026-12',
            'paid_at' => now(),
        ]);

        // Other competence month and other user data must be ignored
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Debit,
            'amount_cents' => 99999,
            'status' => TransactionStatus::Paid,
            'competence_month' => '2026-11',
            'paid_at' => now(),
        ]);
        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $otherCategory->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Debit,
            'amount_cents' => 88888,
            'status' => TransactionStatus::Paid,
            'competence_month' => '2026-12',
            'paid_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/summary?competence_month=2026-12')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'competence_month' => '2026-12',
                    'total_income_cents' => 500000,
                    'total_fixed_committed_cents' => 150000,
                    'total_variable_estimated_cents' => 22000,
                    'total_immediate_expenses_cents' => 50000,
                    'total_credit_invoice_cents' => 0,
                    'total_projected_expenses_cents' => 222000,
                    'projected_balance_cents' => 278000,
                ],
            ]);
    }
}
