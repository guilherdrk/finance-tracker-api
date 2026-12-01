<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Enums\PaymentMethod;
use App\Models\User;
use App\Models\Category;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'recurring_bill_id' => null,
            'description' => fake()->sentence(),
            'type' => fake()->randomElement(TransactionType::cases()),
            'payment_method' => fake()->randomElement(PaymentMethod::cases()),
            'status' => TransactionStatus::Pending,
            'competence_month' => now()->format('Y-m'),
            'due_date' => now()->toDateString(),
            'paid_at' => null,
            'amount_cents' => fake()->numberBetween(100, 10000),
        ];
    }
}
