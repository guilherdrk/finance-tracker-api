<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BillingType;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecurringBillApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_recurring_bills(): void
    {
        $this->getJson('/api/recurring-bills')->assertUnauthorized();
    }

    public function test_user_can_list_only_their_own_recurring_bills_with_category(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $category = Category::factory()->for($user)->create(['name' => 'Utilities']);
        $otherCategory = Category::factory()->for($otherUser)->create();

        RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Electricity',
        ]);
        RecurringBill::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $otherCategory->id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/recurring-bills')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Electricity')
            ->assertJsonPath('data.0.category.name', 'Utilities');
    }

    public function test_user_can_create_recurring_bill(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $payload = [
            'category_id' => $category->id,
            'name' => 'Electricity',
            'billing_type' => BillingType::Variable->value,
            'default_amount_cents' => 25000,
            'due_day' => 10,
        ];

        $this->postJson('/api/recurring-bills', $payload)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Electricity')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('recurring_bills', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Electricity',
            'billing_type' => 'variable',
            'default_amount_cents' => 25000,
            'due_day' => 10,
            'is_active' => true,
        ]);
    }

    public function test_user_cannot_create_recurring_bill_with_another_users_category(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherCategory = Category::factory()->for($otherUser)->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/recurring-bills', [
            'category_id' => $otherCategory->id,
            'name' => 'Unauthorized Bill',
            'billing_type' => BillingType::Fixed->value,
            'default_amount_cents' => 10000,
            'due_day' => 5,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_user_cannot_view_update_or_delete_another_users_recurring_bill(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userCategory = Category::factory()->for($user)->create();
        $otherCategory = Category::factory()->for($otherUser)->create();
        $otherBill = RecurringBill::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $otherCategory->id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/recurring-bills/{$otherBill->id}")
            ->assertForbidden();

        $this->putJson("/api/recurring-bills/{$otherBill->id}", [
            'category_id' => $userCategory->id,
            'name' => 'Hijacked Bill',
            'billing_type' => BillingType::Fixed->value,
            'default_amount_cents' => 15000,
            'due_day' => 15,
        ])->assertForbidden();

        $this->deleteJson("/api/recurring-bills/{$otherBill->id}")
            ->assertForbidden();
    }

    public function test_user_can_update_and_delete_their_own_recurring_bill(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();
        $bill = RecurringBill::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);
        Sanctum::actingAs($user);

        $this->putJson("/api/recurring-bills/{$bill->id}", [
            'category_id' => $category->id,
            'name' => 'Internet Fiber',
            'billing_type' => BillingType::Fixed->value,
            'default_amount_cents' => 12990,
            'due_day' => 15,
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Internet Fiber')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/recurring-bills/{$bill->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('recurring_bills', ['id' => $bill->id]);
    }
}
