<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Contracts\PaymentMethodProcessorInterface;
use App\Enums\PaymentMethod;
use App\Exceptions\UnsupportedPaymentMethodException;

final class PaymentProcessorResolver
{
    /**
     * @param  iterable<PaymentMethodProcessorInterface>  $processors
     */
    public function __construct(
        private readonly iterable $processors,
    ) {}

    public function resolve(PaymentMethod $method): PaymentMethodProcessorInterface
    {
        foreach ($this->processors as $processor) {
            if ($processor->supports($method)) {
                return $processor;
            }
        }

        throw UnsupportedPaymentMethodException::forMethod($method);
    }
}
