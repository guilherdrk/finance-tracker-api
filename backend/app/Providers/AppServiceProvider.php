<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\BillAmountEstimatorInterface;
use App\Contracts\PaidBillHistoryRepositoryInterface;
use App\Repositories\EloquentPaidBillHistoryRepository;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
