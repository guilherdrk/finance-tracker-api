<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\PaymentMethod;
use RuntimeException;

final class UnsupportedPaymentMethodException extends RuntimeException
{
    public static function forMethod(PaymentMethod $method): self
    {
        return new self("Payment method [{$method->value}] is not supported yet.");
    }
}
