<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Carbon\CarbonImmutable;

final readonly class CreateTransactionData
{
    public function __construct(
        public int $userId,
        public int $categoryId,
        public TransactionType $type,
        public PaymentMethod $paymentMethod,
        public string $description,
        public int $amountCents,
        public CarbonImmutable $dueDate,
        public TransactionStatus $status = TransactionStatus::Paid,
        public ?CarbonImmutable $paidAt = null,
        public ?int $recurringBillId = null,
    ) {}
}
