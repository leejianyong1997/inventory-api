<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use App\Support\ProductCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Suppliers
 */
class SupplierController extends Controller
{
    /**
     * List all suppliers.
     */
    public function index(): AnonymousResourceCollection
    {
        return SupplierResource::collection(Supplier::withCount('products')->orderBy('name')->get());
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $supplier = Supplier::create($request->validated());

        return (new SupplierResource($supplier))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): SupplierResource
    {
        $supplier->update($request->validated());

        ProductCache::bump();

        return new SupplierResource($supplier);
    }

    /**
     * Delete a supplier; pivot rows cascade at the database level.
     */
    public function destroy(Supplier $supplier): Response
    {
        $supplier->delete();

        ProductCache::bump();

        return response()->noContent();
    }
}
