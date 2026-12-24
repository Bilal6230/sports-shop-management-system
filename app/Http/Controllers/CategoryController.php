<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The categories tab of the Products page. */
class CategoryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        return $this->save($request, new Category, 'Added a category');
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        return $this->save($request, $category, 'Updated a category');
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['category' => "“{$category->name}” is still used by some products."]);
        }

        $category->delete();
        Activity::record($request->user(), 'product', 'Deleted a category', $category->name);

        return ProductController::changed();
    }

    private function save(Request $request, Category $category, string $action): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('categories', 'name')->ignore($category)],
            'icon' => ['required', Rule::in(array_keys(Category::ICONS))],
        ]);
        $data['tone'] = Category::ICONS[$data['icon']];

        $category->fill($data)->save();
        Activity::record($request->user(), 'product', $action, $category->name);

        return ProductController::changed();
    }
}
