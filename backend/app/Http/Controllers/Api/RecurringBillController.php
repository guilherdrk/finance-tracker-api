<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecurringBillRequest;
use App\Http\Requests\UpdateRecurringBillRequest;
use App\Http\Resources\RecurringBillResource;
use App\Models\RecurringBill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class RecurringBillController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $bills = $request->user()->recurringBills()->with('category')->orderBy('due_day')->orderBy('name')->get();

        return RecurringBillResource::collection($bills);
    }

    public function store(StoreRecurringBillRequest $request): RecurringBillResource
    {
        $bill = $request->user()->recurringBills()->create($request->validated());
        $bill->refresh()->load('category');

        return new RecurringBillResource($bill);
    }

    public function show(RecurringBill $recurringBill): RecurringBillResource
    {
        Gate::authorize('view', $recurringBill);
        $recurringBill->load('category');

        return new RecurringBillResource($recurringBill);
    }

    public function update(UpdateRecurringBillRequest $request, RecurringBill $recurringBill): RecurringBillResource
    {
        Gate::authorize('update', $recurringBill);
        $recurringBill->update($request->validated());
        $recurringBill->load('category');

        return new RecurringBillResource($recurringBill);
    }

    public function destroy(RecurringBill $recurringBill): Response
    {
        Gate::authorize('delete', $recurringBill);
        $recurringBill->delete();

        return response()->noContent();
    }
}
