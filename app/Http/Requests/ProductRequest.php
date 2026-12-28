<?php

namespace App\Http\Requests;

use App\Models\ProductSize;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Adding or editing a product with its sizes. The route checks the permission.
 */
class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->input('code'))),
            'wholesale_price' => $this->input('wholesale_price') ?: null,
        ]);

        if ($this->route('product')?->purchaseItems()->exists()) {
            $this->merge(['purchase_price' => $this->route('product')->average_cost]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('products', 'code')->ignore($this->route('product'))],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'purchase_price' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'retail_price' => ['required', 'integer', 'gte:purchase_price', 'max:9999999'],
            'wholesale_price' => ['nullable', 'integer', 'gte:purchase_price', 'lte:retail_price'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['required', 'boolean'],
            'sizes' => ['required', 'array', 'list', 'min:1', 'max:60'],
            'sizes.*' => ['array'],
            'sizes.*.id' => ['nullable', 'integer', 'distinct', Rule::in($this->currentSizes()->modelKeys())],
            'sizes.*.name' => ['nullable', 'string', 'max:30', 'distinct:ignore_case'],
            'sizes.*.opening_stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];

        foreach ((array) $this->input('sizes') as $index => $size) {
            $rules["sizes.{$index}.barcode"] = [
                'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/', 'distinct:ignore_case',
                Rule::unique('product_sizes', 'barcode')->ignore(is_array($size) ? ($size['id'] ?? null) : null),
            ];
        }

        return $rules;
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $sizes = collect($this->input('sizes'));

            if ($sizes->count() > 1) {
                foreach ($sizes as $index => $size) {
                    if (blank($size['name'] ?? null)) {
                        $validator->errors()->add("sizes.{$index}.name", 'Enter the size.');
                    }
                }
            }

            foreach ($this->currentSizes()->except($sizes->pluck('id')->filter()->all()) as $removed) {
                if ($removed->stock !== 0) {
                    $validator->errors()->add('sizes', $removed->cannotRemoveMessage());
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.unique' => 'Another product already uses this code.',
            'retail_price.gte' => 'Retail price is below the purchase cost.',
            'wholesale_price.gte' => 'Wholesale is below the purchase cost.',
            'wholesale_price.lte' => 'Wholesale should not be above retail.',
            'sizes.*.id.in' => 'This size was changed by someone else. Reload the page and try again.',
            'sizes.*.name.distinct' => 'This size is listed twice.',
            'sizes.*.barcode.distinct' => 'This barcode is used twice.',
            'sizes.*.barcode.unique' => 'Another product already uses this barcode.',
            'sizes.*.barcode.regex' => 'Use only letters, numbers and dashes.',
        ];
    }

    /** @return array<string, mixed> */
    public function attributesForProduct(): array
    {
        return [
            ...$this->safe()->only(['name', 'code', 'category_id', 'brand_id', 'retail_price', 'min_stock', 'is_active']),
            'average_cost' => $this->validated('purchase_price'),
            'wholesale_price' => $this->validated('wholesale_price') ?? $this->validated('retail_price'),
        ];
    }

    /** @return Collection<int, ProductSize> */
    private function currentSizes(): Collection
    {
        return $this->route('product')?->sizes ?? new Collection;
    }
}
