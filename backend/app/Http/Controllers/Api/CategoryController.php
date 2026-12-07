<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $categories = $request->user()->categories()->orderBy('name')->get();
        return CategoryResource::collection($categories);
    }

    public function store(StoreCategoryRequest $request): CategoryResource
    {
        $category = $request->user()->categories()->create($request->validated());
        return new CategoryResource($category);
    }

    public function show(Category $category): CategoryResource
    {
        Gate::authorize('view', $category);
        return new CategoryResource($category);
    }

    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        Gate::authorize('update', $category);
        $category->update($request->validated());
        return new CategoryResource($category);
    }

    public function destroy(Category $category): Response|JsonResponse
    {
        Gate::authorize('delete', $category);
        if ($category->recurringBills()->exists() || $category->transactions()->exists()) {
            return response()->json(['message' => 'Category cannot be deleted while in use.'],
                Response::HTTP_CONFLICT);
        }
        $category->delete();
        return response()->noContent();
        
    }
}