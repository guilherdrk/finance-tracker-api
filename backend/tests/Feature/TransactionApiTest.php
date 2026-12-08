<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_transactions(): void
    {
        $this->getJson('/api/transactions')->assertUnauthorized();
        $this->postJson('/api/transactions', [])->assertUnauthorized();
    }

    public function test_user_can_create_immediate_transactions_via_debit_pix_and_cash(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->expense()->create(['name' => 'Groceries']);
        Sanctum::actingAs($user);

        foreach ([PaymentMethod::Debit, PaymentMethod::Pix, PaymentMethod::Cash] as $method) {
            $response = $this->postJson('/api/transactions', [
                'category_id' => $category->id,
                'type' => TransactionType::Expense->value,
                'payment_method' => $method->value,
                'description' => "Supermarket ({$method->value})",
                'amount_cents' => 12550,
                'due_date' => '2026-12-10',
            ]);

            $response->assertCreated()
                ->assertJsonPath('data.payment_method', $method->value)
                ->assertJsonPath('data.status', TransactionStatus::Paid->value)
                ->assertJsonPath('data.competence_month', '2026-12')
                ->assertJsonPath('data.category.name', 'Groceries');

            $this->assertNotNull($response->json('data.paid_at'));
        }

        $this->assertDatabaseCount('transactions', 3);
    }

    public function test_pending_transaction_keeps_paid_at_as_null(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->expense()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/transactions', [
            'category_id' => $category->id,
            'type' => TransactionType::Expense->value,
            'payment_method' => PaymentMethod::Pix->value,
            'description' => 'Scheduled bill',
            'amount_cents' => 8900,
            'due_date' => '2026-12-20',
            'status' => TransactionStatus::Pending->value,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', TransactionStatus::Pending->value)
            ->assertJsonPath('data.paid_at', null);
    }

    public function test_credit_payment_method_returns_unprocessable_until_credit_strategy_is_registered(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->expense()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/transactions', [
            'category_id' => $category->id,
            'type' => TransactionType::Expense->value,
            'payment_method' => PaymentMethod::Credit->value,
            'description' => 'Laptop',
            'amount_cents' => 350000,
            'due_date' => '2026-12-15',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Payment method [credit] is not supported yet.');
    }

    public function test_user_cannot_create_transaction_with_another_users_category(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherCategory = Category::factory()->for($otherUser)->expense()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/transactions', [
            'category_id' => $otherCategory->id,
            'type' => TransactionType::Expense->value,
            'payment_method' => PaymentMethod::Pix->value,
            'description' => 'Invalid cross-user transaction',
            'amount_cents' => 5000,
            'due_date' => '2026-12-10',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_user_can_list_only_their_own_transactions_and_filter_by_competence_month(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $category = Category::factory()->for($user)->expense()->create(['name' => 'Transport']);
        $otherCategory = Category::factory()->for($otherUser)->expense()->create();

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'description' => 'December ride',
            'competence_month' => '2026-12',
            'due_date' => '2026-12-05',
        ]);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'description' => 'November ride',
            'competence_month' => '2026-11',
            'due_date' => '2026-11-05',
        ]);

        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $otherCategory->id,
            'description' => 'Other user December ride',
            'competence_month' => '2026-12',
            'due_date' => '2026-12-05',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/transactions?competence_month=2026-12')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.description', 'December ride')
            ->assertJsonPath('data.0.category.name', 'Transport');
    }
}
