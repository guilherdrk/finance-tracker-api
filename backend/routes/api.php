<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\RecurringBillController;
use App\Http\Controllers\Api\SummaryController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('recurring-bills', RecurringBillController::class);
    Route::apiResource('transactions', TransactionController::class)->only(['index', 'store']);
    Route::get('summary', [SummaryController::class, 'show']);
    Route::post('summary/generate', [SummaryController::class, 'generate']);
});
