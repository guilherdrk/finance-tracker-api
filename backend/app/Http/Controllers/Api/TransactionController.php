<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\UnsupportedPaymentMethodException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Services\Payment\PaymentProcessorResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TransactionController extends Controller
{
    public function __construct(
        private readonly PaymentProcessorResolver $processorResolver,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $competenceMonth = $request->query('competence_month');

        $transactions = $request->user()
            ->transactions()
            ->with('category')
            ->when(
                is_string($competenceMonth) && $competenceMonth !== '',
                static fn ($query) => $query->where('competence_month', $competenceMonth),
            )
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        return TransactionResource::collection($transactions);
    }

    public function store(StoreTransactionRequest $request): TransactionResource|JsonResponse
    {
        $dto = $request->toDto();

        try {
            $processor = $this->processorResolver->resolve($dto->paymentMethod);
            $transaction = $processor->process($dto);
        } catch (UnsupportedPaymentMethodException $exception) {
            return response()->json(
                ['message' => $exception->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $transaction->load('category');

        return new TransactionResource($transaction);
    }
}
