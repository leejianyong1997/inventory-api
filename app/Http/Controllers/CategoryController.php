<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\ProductCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Categories
 */
class CategoryController extends Controller
{
    /**
     * List all categories.
     */
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(Category::withCount('products')->orderBy('name')->get());
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        ProductCache::bump();

        return new CategoryResource($category);
    }

    /**
     * Delete a category that has no products (soft-deleted ones included).
     */
    public function destroy(Category $category): JsonResponse|Response
    {
        if ($category->products()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a category that still has products (soft-deleted ones included).',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $category->delete();

        return response()->noContent();
    }
}
