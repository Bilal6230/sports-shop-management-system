<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Activity;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.products.index', [
            ...self::data(),
            'tab' => in_array($request->query('tab'), ['categories', 'brands'], true) ? $request->query('tab') : 'products',
            'icons' => Category::ICONS,
            'lowStock' => setting('sales.low_stock_default'),
        ]);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            $product = Product::create($request->attributesForProduct());
            $this->saveSizes($request, $product);
            Activity::record($request->user(), 'product', 'Added a product', "{$product->name} ({$product->code})");
        });

        return self::changed();
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        DB::transaction(function () use ($request, $product) {
            $product->fill($request->attributesForProduct());
            $prices = $this->priceChanges($product);
            $product->save();
            $this->saveSizes($request, $product);

            $prices
                ? Activity::record($request->user(), 'product', 'Changed a price', mb_strimwidth("{$product->name}: ".implode(', ', $prices), 0, 250, '…'))
                : Activity::record($request->user(), 'product', 'Updated a product', $product->name);
        });

        return self::changed();
    }

    /** Activate or deactivate one or more products. */
    public function updateStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'list'],
            'ids.*' => ['integer', 'exists:products,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $products = Product::whereKey($data['ids'])->where('is_active', ! $data['is_active'])->get();

            foreach ($products as $product) {
                $product->update(['is_active' => $data['is_active']]);
                Activity::record($request->user(), 'product', $data['is_active'] ? 'Activated a product' : 'Deactivated a product', $product->name);
            }
        });

        return self::changed();
    }

    /** Save the sizes in the order they were sent, and take away the ones left out. */
    private function saveSizes(ProductRequest $request, Product $product): void
    {
        $rows = collect($request->validated('sizes'));

        // Locked, so stock can't arrive in a size while it's being removed.
        $sizes = $product->allSizes()->lockForUpdate()->get()->keyBy('id');

        foreach ($sizes->where('is_active', true)->except($rows->pluck('id')->filter()->all()) as $removed) {
            if ($removed->stock !== 0) {
                throw ValidationException::withMessages(['sizes' => $removed->cannotRemoveMessage()]);
            }
            $removed->update(['is_active' => false]);
        }

        foreach ($rows as $position => $row) {
            $name = trim($row['name'] ?? '');

            // Adding back a size that was removed earlier continues its history.
            $size = isset($row['id'])
                ? $sizes[$row['id']]
                : $sizes->first(fn (ProductSize $size) => ! $size->is_active && mb_strtolower($size->name) === mb_strtolower($name)) ?? $product->allSizes()->make();

            $size->fill(['name' => $name, 'position' => $position, 'is_active' => true]);
            if (isset($row['id']) || filled($row['barcode'] ?? null)) {
                $size->barcode = $row['barcode'] ?? null;
            }
            $size->save();

            if (! isset($row['id']) && ($row['opening_stock'] ?? 0) > 0) {
                $size->moveStock($request->user(), 'opening', (int) $row['opening_stock']);
            }
        }
    }

    /** @return list<string> */
    private function priceChanges(Product $product): array
    {
        $changes = [];
        foreach (['average_cost' => 'cost', 'retail_price' => 'retail', 'wholesale_price' => 'wholesale'] as $field => $label) {
            if ($product->isDirty($field)) {
                $changes[] = "{$label} ".rs($product->getOriginal($field)).' to '.rs($product->$field);
            }
        }

        return $changes;
    }

    /** After a change the page swaps in the fresh lists. */
    public static function changed(): JsonResponse
    {
        return response()->json(self::data());
    }

    /** @return array{products: array<mixed>, categories: array<mixed>, brands: array<mixed>} */
    private static function data(): array
    {
        return [
            'products' => Product::with(['category', 'brand', 'sizes'])->withExists('purchaseItems')->orderBy('id')->get()->map(fn (Product $product) => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'category_id' => $product->category_id,
                'icon' => $product->category->icon,
                'tone' => $product->category->tone,
                'brand_id' => $product->brand_id,
                'brand' => $product->brand->name ?? '',
                'purchase_price' => $product->average_cost,
                'has_purchases' => $product->purchase_items_exists,
                'retail_price' => $product->retail_price,
                'wholesale_price' => $product->wholesale_price,
                'min_stock' => $product->min_stock,
                'is_active' => $product->is_active,
                'stock' => $product->sizes->sum('stock'),
                'sizes' => $product->sizes->map(fn (ProductSize $size) => $size->only(['id', 'name', 'barcode', 'stock']))->all(),
                'updated_at' => $product->updated_at?->toIso8601String(),
            ])->all(),
            'categories' => Category::orderBy('id')->get(['id', 'name', 'icon', 'tone'])->toArray(),
            'brands' => Brand::orderBy('name')->get(['id', 'name', 'country'])->toArray(),
        ];
    }
}
