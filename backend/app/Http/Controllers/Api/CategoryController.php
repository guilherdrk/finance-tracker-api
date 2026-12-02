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
        // TODO: buscar apenas categorias do usuário autenticado ordenadas por name
        //       e retornar CategoryResource::collection(...)
        $categories = $request->user()->categories()->orderBy('name')->get();

        return CategoryResource::collection($categories);
    }

    public function store(StoreCategoryRequest $request): CategoryResource
    {
        // TODO: criar via $request->user()->categories()->create($request->validated())
        //       e retornar new CategoryResource($category) (Laravel já envia 201 vCreated!)
        $category = $request->user()->categories()->create($request->validated());

        return new CategoryResource($category);
    }

    public function show(Category $category): CategoryResource
    {
        // TODO: Gate::authorize('view', $category) e retornar new CategoryResource($category)
        Gate::authorize('view', $category);

        return new CategoryResource($category);
    }

    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        // TODO: Gate::authorize('update', $category), atualizar com $request->validated()
        //       e retornar new CategoryResource($category)
        Gate::authorize('update', $category);
        $category->update($request->validated());

        return new CategoryResource($category);
    }

    public function destroy(Category $category): Response|JsonResponse
    {
        // TODO: Gate::authorize('delete', $category)
        // TODO: se $category->recurringBills()->exists() || $category->transactions()->exists(),
        //       retornar response()->json(['message' => 'Category cannot be deleted while in use.'], Response::HTTP_CONFLICT)
        // TODO: caso contrário, deletar e retornar response()->noContent()
        Gate::authorize('delete', $category);
        if ($category->recurringBills()->exists() || $category->transactions()->exists()) {
            return response()->json(['message' => 'Category cannot be deleted while in use.'],
                Response::HTTP_CONFLICT);
        }
        $category->delete();

        return response()->noContent();

    }
}
