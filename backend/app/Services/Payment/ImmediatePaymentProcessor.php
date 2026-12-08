<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Contracts\PaymentMethodProcessorInterface;
use App\DTOs\CreateTransactionData;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Exceptions\UnsupportedPaymentMethodException;
use App\Models\Transaction;
use Carbon\CarbonImmutable;

final class ImmediatePaymentProcessor implements PaymentMethodProcessorInterface
{
    private const SUPPORTED_METHODS = [
        PaymentMethod::Debit,
        PaymentMethod::Pix,
        PaymentMethod::Cash,
    ];

    public function supports(PaymentMethod $method): bool
    {
        return in_array($method, self::SUPPORTED_METHODS, true);
    }

    public function process(CreateTransactionData $data): Transaction
    {
        if (! $this->supports($data->paymentMethod)) {
            throw UnsupportedPaymentMethodException::forMethod($data->paymentMethod);
        }

        $paidAt = $data->status === TransactionStatus::Paid
            ? ($data->paidAt ?? CarbonImmutable::now())
            : null;

        return Transaction::create([
            'user_id' => $data->userId,
            'category_id' => $data->categoryId,
            'recurring_bill_id' => $data->recurringBillId,
            'type' => $data->type,
            'payment_method' => $data->paymentMethod,
            'description' => $data->description,
            'amount_cents' => $data->amountCents,
            'status' => $data->status,
            'competence_month' => $data->dueDate->format('Y-m'),
            'due_date' => $data->dueDate->toDateString(),
            'paid_at' => $paidAt,
        ]);
    }
}
