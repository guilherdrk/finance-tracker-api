<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Payment;

use App\Contracts\PaymentMethodProcessorInterface;
use App\DTOs\CreateTransactionData;
use App\Enums\PaymentMethod;
use App\Exceptions\UnsupportedPaymentMethodException;
use App\Models\Transaction;
use App\Services\Payment\ImmediatePaymentProcessor;
use App\Services\Payment\PaymentProcessorResolver;
use PHPUnit\Framework\TestCase;

final class PaymentProcessorResolverTest extends TestCase
{
    public function test_it_resolves_immediate_processor_for_debit_pix_and_cash(): void
    {
        $immediateProcessor = new ImmediatePaymentProcessor;
        $resolver = new PaymentProcessorResolver([$immediateProcessor]);

        $this->assertSame($immediateProcessor, $resolver->resolve(PaymentMethod::Debit));
        $this->assertSame($immediateProcessor, $resolver->resolve(PaymentMethod::Pix));
        $this->assertSame($immediateProcessor, $resolver->resolve(PaymentMethod::Cash));
    }

    public function test_it_throws_exception_for_unsupported_payment_method(): void
    {
        $resolver = new PaymentProcessorResolver([new ImmediatePaymentProcessor]);

        $this->expectException(UnsupportedPaymentMethodException::class);
        $this->expectExceptionMessage('Payment method [credit] is not supported yet.');

        $resolver->resolve(PaymentMethod::Credit);
    }

    public function test_it_supports_adding_new_strategy_without_modifying_resolver(): void
    {
        $creditProcessor = new class implements PaymentMethodProcessorInterface
        {
            public function supports(PaymentMethod $method): bool
            {
                return $method === PaymentMethod::Credit;
            }

            public function process(CreateTransactionData $data): Transaction
            {
                return new Transaction;
            }
        };

        $resolver = new PaymentProcessorResolver([
            new ImmediatePaymentProcessor,
            $creditProcessor,
        ]);

        $this->assertSame($creditProcessor, $resolver->resolve(PaymentMethod::Credit));
    }
}
