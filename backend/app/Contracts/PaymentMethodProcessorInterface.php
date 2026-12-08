<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\CreateTransactionData;
use App\Enums\PaymentMethod;
use App\Models\Transaction;

interface PaymentMethodProcessorInterface
{
    public function supports(PaymentMethod $method): bool;

    public function process(CreateTransactionData $data): Transaction;
}
