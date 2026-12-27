<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\ProductSize;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    /** Movement history shows this many days, up to this many entries. */
    private const HISTORY_DAYS = 90;

    private const HISTORY_LIMIT = 5000;

    /** Entries in the history of a single item. */
    private const ITEM_HISTORY_LIMIT = 100;

    /** The reasons for changing stock by hand, and whether each adds or removes. */
    private const ADJUSTMENTS = ['damaged' => -1, 'lost' => -1, 'found' => 1, 'count' => 0];

    public function index(Request $request): View
    {
        return view('pages.inventory.index', [
            ...$this->data(),
            'categories' => Category::orderBy('id')->get(['id', 'name', 'icon', 'tone'])->toArray(),
            'types' => StockMovement::TYPES,
            'tab' => $request->query('tab') === 'movements' ? 'movements' : 'stock',
            'stockFilter' => in_array($request->query('stock'), ['low', 'out'], true) ? $request->query('stock') : '',
        ]);
    }

    /** Everything that happened to one item, newest first. */
    public function history(ProductSize $size): JsonResponse
    {
        return response()->json(['movements' => $this->rows($size->movements()->getQuery()->limit(self::ITEM_HISTORY_LIMIT))]);
    }

    public function adjust(Request $request): JsonResponse
    {
        $data = $request->validate([
            'size_id' => ['required', 'integer', Rule::exists('product_sizes', 'id')->where('is_active', true)],
            'type' => ['required', Rule::in(array_keys(self::ADJUSTMENTS))],
            'quantity' => ['required', 'integer', $request->input('type') === 'count' ? 'min:0' : 'min:1', 'max:100000'],
            'note' => ['nullable', 'required_if:type,damaged,lost', 'string', 'max:255'],
        ], ['note.required_if' => 'Add a short note so the owner knows what happened.']);

        DB::transaction(function () use ($request, $data) {
            $size = ProductSize::with('product')->findOrFail($data['size_id']);
            $quantity = (int) $data['quantity'];
            $note = $data['note'] ?? null;

            $movement = $data['type'] === 'count'
                ? $size->countStock($request->user(), $quantity, $note)
                : $size->moveStock($request->user(), $data['type'], self::ADJUSTMENTS[$data['type']] * $quantity, $note);

            $item = $size->product->name.($size->name === '' ? '' : ", size {$size->name}");
            Activity::record($request->user(), 'stock', 'Adjusted stock', sprintf('%s: %+d %s, now %d', $item, $movement->quantity, mb_strtolower(StockMovement::TYPES[$movement->type]['label']), $movement->balance_after));
        });

        return response()->json($this->data());
    }

    /** @return array{items: array<mixed>, movements: array<mixed>} */
    private function data(): array
    {
        return [
            // One item for each size, because that's how stock is counted.
            'items' => ProductSize::with(['product.category', 'product.brand', 'latestMovement'])
                ->where('is_active', true)
                ->orderBy('product_id')
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map(fn (ProductSize $size) => [
                    'id' => $size->id,
                    'product_id' => $size->product_id,
                    'name' => $size->product->name,
                    'size' => $size->name,
                    'code' => $size->product->code,
                    'barcode' => $size->barcode,
                    'category_id' => $size->product->category_id,
                    'category' => $size->product->category->name,
                    'icon' => $size->product->category->icon,
                    'tone' => $size->product->category->tone,
                    'brand' => $size->product->brand->name ?? '',
                    'purchase_price' => $size->product->average_cost,
                    'retail_price' => $size->product->retail_price,
                    'stock' => $size->stock,
                    'min_stock' => $size->product->min_stock,
                    'is_active' => $size->product->is_active,
                    'last_movement' => $size->latestMovement ? [
                        'type' => $size->latestMovement->type,
                        'quantity' => $size->latestMovement->quantity,
                        'created_at' => $size->latestMovement->created_at->toIso8601String(),
                    ] : null,
                ])->all(),
            'movements' => $this->rows(StockMovement::where('created_at', '>=', now()->subDays(self::HISTORY_DAYS))->limit(self::HISTORY_LIMIT)),
        ];
    }

    /**
     * @param  Builder<StockMovement>  $query
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->with(['size.product', 'user'])->latest('id')->get()->map(fn (StockMovement $movement) => [
            'id' => $movement->id,
            'item_id' => $movement->product_size_id,
            'name' => $movement->size->product->name,
            'size' => $movement->size->name,
            'code' => $movement->size->product->code,
            'type' => $movement->type,
            'quantity' => $movement->quantity,
            'balance_after' => $movement->balance_after,
            'unit_cost' => $movement->unit_cost,
            'reference' => $movement->reference(),
            'note' => $movement->note,
            'user' => $movement->user->name,
            'created_at' => $movement->created_at->toIso8601String(),
        ])->all();
    }
}
