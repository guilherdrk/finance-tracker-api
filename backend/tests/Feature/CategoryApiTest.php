<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_categories(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
    }

    public function test_user_can_list_only_their_own_categories(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Category::factory()->for($user)->create(['name' => 'User Category']);
        Category::factory()->for($otherUser)->create(['name' => 'Other User Category']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'User Category');
    }

    public function test_user_can_create_category_and_duplicate_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = ['name' => 'Housing', 'type' => TransactionType::Expense->value];

        $this->postJson('/api/categories', $payload)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Housing');

        $this->assertDatabaseHas('categories', [
            'user_id' => $user->id,
            'name' => 'Housing',
            'type' => 'expense',
        ]);

        $this->postJson('/api/categories', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_user_can_update_their_own_category_keeping_same_name(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $category = Category::factory()->for($user)->create(['name' => 'Food', 'type' => TransactionType::Expense->value]);

        $payload = ['name' => 'Food', 'type' => TransactionType::Expense->value];

        $this->putJson("/api/categories/{$category->id}", $payload)
            ->assertOk()
            ->assertJsonPath('data.name', 'Food');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Food',
            'type' => 'expense',
        ]);
    }

    public function test_user_cannot_view_update_or_delete_another_users_category(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $category = Category::factory()->for($otherUser)->create(['name' => 'Other User Category']);

        Sanctum::actingAs($user);

        $this->getJson("/api/categories/{$category->id}")->assertForbidden();
        $this->putJson("/api/categories/{$category->id}", ['name' => 'New Name', 'type' => TransactionType::Expense->value])->assertForbidden();
        $this->deleteJson("/api/categories/{$category->id}")->assertForbidden();

    }

    public function test_user_cannot_delete_category_in_use_but_can_delete_unused_category(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $categoryInUse = Category::factory()->for($user)->create();

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $categoryInUse->id,
        ]);
        $categoryUnused = Category::factory()->for($user)->create();

        $this->deleteJson("/api/categories/{$categoryInUse->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Category cannot be deleted while in use.');

        $this->deleteJson("/api/categories/{$categoryUnused->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('categories', ['id' => $categoryUnused->id]);
    }
}
