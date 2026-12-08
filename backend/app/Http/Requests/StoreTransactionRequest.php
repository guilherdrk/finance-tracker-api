<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\CreateTransactionData;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $userId)],
            'recurring_bill_id' => ['nullable', 'integer', Rule::exists('recurring_bills', 'id')->where('user_id', $userId)],
            'type' => ['required', Rule::enum(TransactionType::class)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'description' => ['required', 'string', 'max:255'],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::enum(TransactionStatus::class)],
            'paid_at' => ['nullable', 'date'],
        ];
    }

    public function toDto(): CreateTransactionData
    {
        $validated = $this->validated();

        return new CreateTransactionData(
            userId: (int) $this->user()->id,
            categoryId: (int) $validated['category_id'],
            type: TransactionType::from($validated['type']),
            paymentMethod: PaymentMethod::from($validated['payment_method']),
            description: $validated['description'],
            amountCents: (int) $validated['amount_cents'],
            dueDate: CarbonImmutable::createFromFormat('Y-m-d', $validated['due_date'])->startOfDay(),
            status: isset($validated['status'])
                ? TransactionStatus::from($validated['status'])
                : TransactionStatus::Paid,
            paidAt: isset($validated['paid_at'])
                ? CarbonImmutable::parse($validated['paid_at'])
                : null,
            recurringBillId: isset($validated['recurring_bill_id'])
                ? (int) $validated['recurring_bill_id']
                : null,
        );
    }
}
