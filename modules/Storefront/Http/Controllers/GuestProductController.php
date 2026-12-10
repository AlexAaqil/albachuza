<?php

namespace Modules\Storefront\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Modules\Product\Models\Product;
use Modules\Product\Models\ProductCategory;
use Modules\Product\Models\ProductBrand;
use Modules\Product\Http\Resources\ProductDetailsResource;
use Modules\Product\Http\Resources\ProductShopPageResource;

class GuestProductController extends Controller
{
    public function productDetails(Product $product)
    {
        $product->load('images');

        $related_products = collect();

        // Same category
        if ($product->product_category_id) {
            $category_products = Product::query()
                ->where('product_category_id', $product->product_category_id)
                ->where('id', '!=', $product->id)
                ->sellable()
                ->where('is_active', true)
                ->inRandomOrder()
                ->limit(8)
                ->get();
            
            $related_products = $related_products->concat($category_products);
        }

        // Same brand
        if ($related_products->count() < 8 && $product->brand_id) {
            $brandProducts = Product::query()
                ->where('brand_id', $product->brand_id)
                ->where('id', '!=', $product->id)
                ->sellable()
                ->where('is_active', true)
                // Exclude products we already grabbed from Step 1
                ->whereNotIn('id', $related_products->pluck('id'))
                ->inRandomOrder()
                ->limit(8 - $related_products->count()) 
                ->get();
            
            $related_products = $related_products->concat($brandProducts);
        }

        // Random products
        if ($related_products->count() < 8) {
            $randomProducts = Product::query()
                ->sellable()
                ->where('id', '!=', $product->id)
                ->where('is_active', true)
                // Exclude products we already grabbed from Steps 1 & 2
                ->whereNotIn('id', $related_products->pluck('id'))
                ->inRandomOrder()
                ->limit(8 - $related_products->count())
                ->get();
            
            $related_products = $related_products->concat($randomProducts);
        }

        return inertia('storefront/products/details/Index', [
            'product' => new ProductDetailsResource($product),
            'related_products' => ProductShopPageResource::collection($related_products)
        ]);
    }

    public function shop(Request $request) 
    {
        $products = Product::query()
            ->search($request->search)

            // Category (slug)
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $request->category));
            })

            // Brand (multi-select by id)
            ->when($request->filled('brand'), function ($query) use ($request) {
                $brandIds = collect((array) $request->input('brand'))
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->unique()
                    ->values();

                if ($brandIds->isNotEmpty()) {
                    $query->whereIn('product_brand_id', $brandIds);
                }
            })

            // Price range
            ->when($request->filled('min_price'), function ($query) use ($request) {
                $query->where('price', '>=', (float) $request->min_price);
            })
            ->when($request->filled('max_price'), function ($query) use ($request) {
                $query->where('price', '<=', (float) $request->max_price);
            })

            ->sellable()
            ->where('is_active', true)
            ->where('current_stock', '>', 0)
            ->with(['images', 'brand'])
            ->orderBy('name')
            ->paginate(100)
            ->withQueryString(); // keeps filters on pagination links
        
        $product_categories = ProductCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->select('id', 'name', 'slug')
            ->get();

        $brands = ProductBrand::query()
            ->whereHas('products', function ($q) {
                $q->where('is_active', true)
                ->where('current_stock', '>', 0);
            })
            ->orderBy('name')
            ->select('id', 'name', 'slug')
            ->get();

        // Price bounds from active products only
        $priceStats = Product::query()
            ->where('is_active', true)
            ->where('current_stock', '>', 0)
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
            ->first();

        $price_buckets = $this->priceBuckets(
            Product::query()
                ->sellable()
                ->where('is_active', true)
                ->where('current_stock', '>', 0)
        );

        return inertia('storefront/products/shop/Index', [
            'products' => ProductShopPageResource::collection($products),
            'product_categories' => $product_categories,
            'brands' => $brands,
            'price_range' => [
                'min' => (int) floor($priceStats->min_price ?? 0),
                'max' => (int) ceil($priceStats->max_price ?? 0),
            ],
            'price_buckets' => $price_buckets,
            'filters' => [
                'search' => $request->search,
                'category' => $request->category,
                'brand' => array_values(array_filter((array) $request->input('brand', []))),
                'min_price' => $request->min_price,
                'max_price' => $request->max_price,
            ]
        ]);
    }

    private function priceBuckets($query): array
    {
        // Total + min/max
        $stats = (clone $query)
            ->selectRaw('COUNT(*) as c, MIN(price) as mn, MAX(price) as mx')
            ->first();

        if (!$stats || $stats->c < 2) {
            return [];
        }

        $count = (int) $stats->c;
        $min   = (float) $stats->mn;
        $max   = (float) $stats->mx;

        // If the range is tiny relative to rounding, don't bother with buckets
        if ($max - $min < 1) {
            return [];
        }

        // Pull the price at 4 cut points (20th, 40th, 60th, 80th percentile).
        // OFFSET-based percentile: works on MySQL/MariaDB without window functions.
        $offsets = [0.2, 0.4, 0.6, 0.8];
        $cuts = [];

        foreach ($offsets as $p) {
            $offset = max(0, (int) floor($count * $p) - 1);
            $row = (clone $query)
                ->orderBy('price')
                ->offset($offset)
                ->limit(1)
                ->value('price');

            if ($row !== null) {
                $cuts[] = (float) $row;
            }
        }

        // Dedupe + sort, and round to sensible currency steps
        $cuts = collect($cuts)
            ->map(fn ($v) => $this->roundPrice($v))
            ->unique()
            ->sort()
            ->values()
            ->all();

        // Build contiguous buckets from [min, cut1, cut2, cut3, cut4, max]
        $edges = array_values(array_unique(array_merge(
            [$this->roundPrice($min)],
            $cuts,
            [$this->roundPrice($max)]
        )));
        sort($edges);

        $buckets = [];
        for ($i = 0; $i < count($edges) - 1; $i++) {
            $lo = $edges[$i];
            $hi = $edges[$i + 1];
            if ($hi <= $lo) continue;

            $buckets[] = [
                'label' => $lo . ' – ' . $hi,
                'min'   => $i === 0 ? null : $lo,          // first bucket: open low end
                'max'   => $i === count($edges) - 2 ? null : $hi, // last bucket: open high end
            ];
        }

        return $buckets;
    }

    private function roundPrice(float $v): int
    {
        // Round to a "nice" step based on magnitude — tweak to your currency
        if ($v >= 10000) return (int) (round($v / 1000) * 1000);
        if ($v >= 1000)  return (int) (round($v / 100) * 100);
        if ($v >= 100)   return (int) (round($v / 10) * 10);
        return (int) round($v);
    }
}