<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;

class FinancialModelsTest extends TestCase
{
    // Dentro da class FinancialModelsTest extends TestCase:
    use RefreshDatabase;

    public function test_models_cast_attributes_and_link_relationships_correctly(): void
    {
        // Arrange: crie $user, $category (Expense), $bill (Variable) e $transaction vinculada aos 3
        $user = User::factory()->create();
        $category = Category::factory()->expense()->create(['user_id' => $user->id]);
        $bill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'billing_type' => BillingType::Variable,
        ]);
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'recurring_bill_id' => $bill->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Pix,
            'status' => TransactionStatus::Estimated,
        ]);

        // Act: recarregue do MySQL para provar que os casts funcionam lendo do banco
        $bill->refresh();
        $transaction->refresh();

        // Assert: valide os casts (assertSame / assertTrue) e os relacionamentos (->is(...) e assertCount)
        $this->assertSame($bill->user_id, $user->id);
        $this->assertSame($bill->category_id, $category->id);
        $this->assertSame($transaction->user_id, $user->id);
        $this->assertSame($transaction->category_id, $category->id);
        $this->assertSame(TransactionType::Expense, $category->type);
        $this->assertSame(BillingType::Variable, $bill->billing_type);
        $this->assertTrue($bill->is_active);
        $this->assertSame(TransactionStatus::Estimated, $transaction->status);
        $this->assertSame(PaymentMethod::Pix, $transaction->payment_method);

        $this->assertTrue($transaction->user->is($user));
        $this->assertTrue($transaction->category->is($category));
        $this->assertTrue($transaction->recurringBill->is($bill));
        $this->assertCount(1, $user->transactions);
    }

    public function test_deleting_category_with_transactions_is_restricted(): void
    {
        // Arrange: crie $user, $category (Expense) e $transaction vinculada aos 2
        $user = User::factory()->create();
        $category = Category::factory()->expense()->create(['user_id' => $user->id]);
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Pix,
            'status' => TransactionStatus::Estimated,
        ]);

        // Act & Assert: tente deletar o category e valide que uma exceção é lançada
        $this->expectException(QueryException::class);
        $category->delete();
    }

    
    public function test_deleting_recurring_bill_sets_transactions_recurring_bill_id_to_null(): void
    {
        // Arrange: crie $user, $category (Expense), $bill (Variable) e $transaction vinculada aos 3
        $user = User::factory()->create();
        $category = Category::factory()->expense()->create(['user_id' => $user->id]);
        $bill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'billing_type' => BillingType::Variable,
        ]);
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'recurring_bill_id' => $bill->id,
            'type' => TransactionType::Expense,
            'payment_method' => PaymentMethod::Pix,
            'status' => TransactionStatus::Estimated,
        ]);

        // Act: delete o bill
        $bill->delete();

        // Assert: recarregue o transaction e valide que o recurring_bill_id é null
        $transaction->refresh();
        $this->assertNull($transaction->recurring_bill_id);
    }

    
}

