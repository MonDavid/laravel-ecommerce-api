<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ApiProductController extends Controller
{
    public function index(Request $request)
    {
        // Query params
        $q          = $request->string('q')->toString();         // search keyword
        $categoryId = $request->integer('category_id');          // filter by category
        $supplierId = $request->integer('supplier_id');          // filter by supplier
        $featured   = $request->input('featured');               // 1/0
        $minPrice   = $request->input('min_price');              // numeric
        $maxPrice   = $request->input('max_price');              // numeric
        $inStock    = $request->input('in_stock');               // 1/0
        $sort       = $request->string('sort')->toString();      // see allowed list below
        $perPage    = min(max((int) $request->input('per_page', 12), 1), 100);

        $query = Product::query()
            ->where('is_active', true)
            ->with([
                'category:id,name,slug',
                'supplier:id,name',
                'images:id,product_id,image_path,is_primary',
                'stock:product_id,quantity',
            ]);

        // Search (name + description)
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'ilike', "%{$q}%")
                    ->orWhere('description', 'ilike', "%{$q}%");
            });
        }

        // Category filter
        if (!is_null($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        // Supplier filter
        if (!is_null($supplierId)) {
            $query->where('supplier_id', $supplierId);
        }

        // Featured
        if ($featured !== null) {
            $query->where('is_featured', filter_var($featured, FILTER_VALIDATE_BOOLEAN));
        }

        // Price range
        if ($minPrice !== null) {
            $query->where('price', '>=', (float) $minPrice);
        }
        if ($maxPrice !== null) {
            $query->where('price', '<=', (float) $maxPrice);
        }

        // In stock (requires stock relationship)
        if ($inStock !== null) {
            $wantInStock = filter_var($inStock, FILTER_VALIDATE_BOOLEAN);
            if ($wantInStock) {
                $query->whereHas('stock', fn ($s) => $s->where('quantity', '>', 0));
            } else {
                $query->whereHas('stock', fn ($s) => $s->where('quantity', '=', 0));
            }
        }

        // Sorting (safe whitelist)
        switch ($sort) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            default:
                // default sort
                $query->orderBy('created_at', 'desc');
        }

        $products = $query->paginate($perPage)->withQueryString();

        return response()->json($products);
    }

    public function show(Product $product)
    {
        if ((bool) ($product->is_active ?? true) === false) {
            abort(404);
        }

        $product->load([
            'category:id,name,slug',
            'images:id,product_id,image_path,is_primary',
            'attributes:id,product_id,name,value',
            'stock:product_id,quantity',
            'supplier:id,name',
        ]);

        return response()->json($product);
    }

    public function related(Product $product, Request $request)
    {
        $limit = min(max((int) $request->input('limit', 8), 1), 24);

        $query = Product::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->with([
                'images:id,product_id,image_path,is_primary',
                'stock:product_id,quantity',
            ]);

        // Prefer same category if available
        if (!empty($product->category_id)) {
            $query->where('category_id', $product->category_id);
        }

        $related = $query
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return response()->json([
            'product_id' => $product->id,
            'data' => $related,
        ]);
    }

    /**
     * Trending: simple heuristic using newest + featured + in-stock.
     * (If you track views or order velocity, we can improve it.)
     */
    public function trending(Request $request)
    {
        $limit = min(max((int) $request->input('limit', 12), 1), 48);

        $products = Product::query()
            ->where('is_active', true)
            ->with([
                'images:id,product_id,image_path,is_primary',
                'stock:product_id,quantity',
                'category:id,name,slug',
            ])
            ->whereHas('stock', fn ($q) => $q->where('quantity', '>', 0))
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return response()->json(['data' => $products]);
    }

    /**
     * Best sellers based on order_items aggregation.
     * Requires order_items table.
     */
    public function bestSellers(Request $request)
    {
        $limit = min(max((int) $request->input('limit', 12), 1), 48);

        $topProductIds = OrderItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as qty_sold'))
            ->groupBy('product_id')
            ->orderByDesc('qty_sold')
            ->limit($limit)
            ->pluck('product_id')
            ->all();

        if (empty($topProductIds)) {
            return response()->json(['data' => []]);
        }

        // Keep ordering same as ranking
        $orderByIds = 'ARRAY[' . implode(',', array_map('intval', $topProductIds)) . ']';

        $products = Product::query()
            ->whereIn('id', $topProductIds)
            ->where('is_active', true)
            ->with([
                'images:id,product_id,image_path,is_primary',
                'stock:product_id,quantity',
                'category:id,name,slug',
            ])
            ->orderByRaw("array_position($orderByIds, id)") // Postgres
            ->get();

        return response()->json(['data' => $products]);
    }
}