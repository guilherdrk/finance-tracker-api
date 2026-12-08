<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\BillAmountEstimatorInterface;
use App\Contracts\PaidBillHistoryRepositoryInterface;
use App\Repositories\EloquentPaidBillHistoryRepository;
use App\Services\Payment\ImmediatePaymentProcessor;
use App\Services\Payment\PaymentProcessorResolver;
use App\Services\VariableBillAmountEstimator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            PaidBillHistoryRepositoryInterface::class,
            EloquentPaidBillHistoryRepository::class,
        );

        $this->app->bind(
            BillAmountEstimatorInterface::class,
            VariableBillAmountEstimator::class,
        );

        $this->app->tag([
            ImmediatePaymentProcessor::class,
        ], 'payment.processors');

        $this->app->bind(
            PaymentProcessorResolver::class,
            static fn ($app): PaymentProcessorResolver => new PaymentProcessorResolver(
                $app->tagged('payment.processors'),
            ),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
