<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ExpenseCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The categories tab of the Expenses page. */
class ExpenseCategoryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        return $this->save($request, new ExpenseCategory, 'Added an expense category');
    }

    public function update(Request $request, ExpenseCategory $category): JsonResponse
    {
        return $this->save($request, $category, 'Updated an expense category');
    }

    public function destroy(Request $request, ExpenseCategory $category): JsonResponse
    {
        DB::transaction(function () use ($request, $category) {
            // Locked, so nobody can add an expense to it between the check and the delete.
            ExpenseCategory::whereKey($category->id)->lockForUpdate()->first();
            if ($category->expenses()->exists()) {
                throw ValidationException::withMessages(['category' => "“{$category->name}” is still used by some expenses."]);
            }

            $category->delete();
            Activity::record($request->user(), 'expense', 'Deleted an expense category', $category->name);
        });

        return $this->changed();
    }

    private function save(Request $request, ExpenseCategory $category, string $action): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('expense_categories', 'name')->ignore($category)],
            'icon' => ['required', Rule::in(array_keys(ExpenseCategory::ICONS))],
        ], ['name.unique' => 'This category already exists.']);

        $category->fill([...$data, 'tone' => ExpenseCategory::ICONS[$data['icon']]])->save();
        Activity::record($request->user(), 'expense', $action, $category->name);

        return $this->changed();
    }

    private function changed(): JsonResponse
    {
        return response()->json(['categories' => ExpenseCategory::rows()]);
    }
}
