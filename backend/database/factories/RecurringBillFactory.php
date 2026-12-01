<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\RecurringBill;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Enums\BillingType;
use App\Models\User;
use App\Models\Category;

/**
 * @extends Factory<RecurringBill>
 */
class RecurringBillFactory extends Factory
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
            'name' => fake()->word(),
            'billing_type' => fake()->randomElement(BillingType::cases()),
            'default_amount_cents' => fake()->numberBetween(100, 10000),
            'due_day' => fake()->numberBetween(1, 28),
            'is_active' => true,
        ];
    }
}
