<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The brands tab of the Products page. */
class BrandController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        return $this->save($request, new Brand, 'Added a brand');
    }

    public function update(Request $request, Brand $brand): JsonResponse
    {
        return $this->save($request, $brand, 'Updated a brand');
    }

    public function destroy(Request $request, Brand $brand): JsonResponse
    {
        if ($brand->products()->exists()) {
            throw ValidationException::withMessages(['brand' => "“{$brand->name}” is still used by some products."]);
        }

        $brand->delete();
        Activity::record($request->user(), 'product', 'Deleted a brand', $brand->name);

        return ProductController::changed();
    }

    private function save(Request $request, Brand $brand, string $action): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('brands', 'name')->ignore($brand)],
            'country' => ['nullable', 'string', 'max:50'],
        ]);

        $brand->fill($data)->save();
        Activity::record($request->user(), 'product', $action, $brand->name);

        return ProductController::changed();
    }
}
