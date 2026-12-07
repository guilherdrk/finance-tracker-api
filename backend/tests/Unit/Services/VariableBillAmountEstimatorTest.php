<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\PaidBillHistoryRepositoryInterface;
use App\Enums\BillingType;
use App\Models\RecurringBill;
use App\Services\VariableBillAmountEstimator;
use PHPUnit\Framework\TestCase;

final class VariableBillAmountEstimatorTest extends TestCase
{
    public function test_fixed_bill_returns_default_amount_without_querying_history(): void
    {
        $repository = $this->createMock(PaidBillHistoryRepositoryInterface::class);
        $repository->expects($this->never())->method('getLastPaidAmountsCents');

        $bill = $this->makeBill(BillingType::Fixed, 150000);
        $estimator = new VariableBillAmountEstimator($repository);

        $this->assertSame(150000, $estimator->estimateCents($bill, '2026-12'));
    }

    public function test_variable_bill_with_no_paid_history_falls_back_to_default_amount(): void
    {
        $repository = $this->createMock(PaidBillHistoryRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('getLastPaidAmountsCents')
            ->with(1, '2026-12', 3)
            ->willReturn([]);

        $bill = $this->makeBill(BillingType::Variable, 22000);
        $estimator = new VariableBillAmountEstimator($repository);

        $this->assertSame(22000, $estimator->estimateCents($bill, '2026-12'));
    }

    public function test_variable_bill_with_fewer_than_three_paid_months_averages_available_months(): void
    {
        $repository = $this->createMock(PaidBillHistoryRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('getLastPaidAmountsCents')
            ->with(1, '2026-12', 3)
            ->willReturn([20000, 30000]);

        $bill = $this->makeBill(BillingType::Variable, 15000);
        $estimator = new VariableBillAmountEstimator($repository);

        $this->assertSame(25000, $estimator->estimateCents($bill, '2026-12'));
    }

    public function test_variable_bill_with_three_paid_months_returns_exact_average(): void
    {
        $repository = $this->createMock(PaidBillHistoryRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('getLastPaidAmountsCents')
            ->with(1, '2026-12', 3)
            ->willReturn([15000, 21000, 24000]);

        $bill = $this->makeBill(BillingType::Variable, 10000);
        $estimator = new VariableBillAmountEstimator($repository);

        $this->assertSame(20000, $estimator->estimateCents($bill, '2026-12'));
    }

    public function test_variable_bill_rounds_inexact_average_up_to_nearest_cent(): void
    {
        $repository = $this->createMock(PaidBillHistoryRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('getLastPaidAmountsCents')
            ->willReturn([10000, 10001, 10001]);

        $bill = $this->makeBill(BillingType::Variable, 10000);
        $estimator = new VariableBillAmountEstimator($repository);

        $this->assertSame(10001, $estimator->estimateCents($bill, '2026-12'));
    }

    public function test_variable_bill_rounds_inexact_average_down_to_nearest_cent(): void
    {
        $repository = $this->createMock(PaidBillHistoryRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('getLastPaidAmountsCents')
            ->willReturn([10000, 10000, 10001]);

        $bill = $this->makeBill(BillingType::Variable, 10000);
        $estimator = new VariableBillAmountEstimator($repository);

        $this->assertSame(10000, $estimator->estimateCents($bill, '2026-12'));
    }

    private function makeBill(BillingType $type, int $defaultAmountCents): RecurringBill
    {
        $bill = new RecurringBill([
            'billing_type' => $type,
            'default_amount_cents' => $defaultAmountCents,
        ]);
        $bill->id = 1;

        return $bill;
    }
}
