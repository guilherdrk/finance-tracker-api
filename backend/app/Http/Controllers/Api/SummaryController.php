<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MonthlySummaryRequest;
use App\Http\Resources\MonthlySummaryResource;
use App\Jobs\GenerateMonthlyRecurringTransactionsJob;
use App\Services\MonthlySummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SummaryController extends Controller
{
    public function __construct(
        private readonly MonthlySummaryService $summaryService,
    ) {}

    public function show(MonthlySummaryRequest $request): MonthlySummaryResource
    {
        $competenceMonth = (string) $request->validated('competence_month');

        $summary = $this->summaryService->summarize(
            userId: (int) $request->user()->id,
            competenceMonth: $competenceMonth,
        );

        return new MonthlySummaryResource($summary);
    }

    public function generate(MonthlySummaryRequest $request): JsonResponse
    {
        $competenceMonth = (string) $request->validated('competence_month');

        GenerateMonthlyRecurringTransactionsJob::dispatch(
            userId: (int) $request->user()->id,
            competenceMonth: $competenceMonth,
        );

        return response()->json([
            'message' => 'Monthly recurring transactions generation queued.',
            'competence_month' => $competenceMonth,
        ], Response::HTTP_ACCEPTED);
    }
}
