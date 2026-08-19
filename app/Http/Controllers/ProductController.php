<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\ProductCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * @group Products
 */
class ProductController extends Controller
{
    private const CACHE_TTL_MINUTES = 10;

    /**
     * List products with optional filters and pagination.
     *
     * Filters: search (name or SKU), category_id, min_price, max_price,
     * stock_level (out_of_stock | low | in_stock).
     */
    public function index(IndexProductRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $filters = Arr::only($validated, ['search', 'category_id', 'min_price', 'max_price', 'stock_level']);
        $perPage = (int) ($validated['per_page'] ?? 15);
        $page = (int) ($validated['page'] ?? 1);

        $cacheKey = sprintf(
            'products:index:v%d:%s',
            ProductCache::version(),
            md5(json_encode([$filters, $perPage, $page]))
        );

        $products = Cache::remember(
            $cacheKey,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            fn () => Product::with(['category', 'suppliers'])
                ->filter($filters)
                ->latest('id')
                ->paginate($perPage)
        );

        return ProductResource::collection($products);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->safe()->except('supplier_ids'));
        $product->suppliers()->sync($request->validated('supplier_ids', []));

        ProductCache::bump();

        return (new ProductResource($product->load(['category', 'suppliers'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load(['category', 'suppliers']));
    }

    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->safe()->except('supplier_ids'));

        if ($request->has('supplier_ids')) {
            $product->suppliers()->sync($request->validated('supplier_ids'));
        }

        ProductCache::bump();

        return new ProductResource($product->load(['category', 'suppliers']));
    }

    public function destroy(Product $product): Response
    {
        $product->delete();

        ProductCache::bump();

        return response()->noContent();
    }
}
