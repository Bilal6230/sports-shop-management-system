<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'icon', 'tone'])]
class ExpenseCategory extends Model
{
    /** The icons a category can have, each with its colour. */
    public const ICONS = [
        'coins' => 'emerald',
        'store' => 'violet',
        'users' => 'sky',
        'zap' => 'amber',
        'truck' => 'emerald',
        'smartphone' => 'zinc',
        'construction' => 'rose',
        'receipt-text' => 'rose',
        'wallet' => 'sky',
        'tag' => 'zinc',
    ];

    /**
     * Without the deleted ones.
     *
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class)->live();
    }

    /**
     * Every category with how often it's used and what was spent on it this month.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rows(): array
    {
        return self::withCount('expenses')
            ->withSum(['expenses as this_month' => fn (Builder $query) => $query->inMonth(0)], 'amount')
            ->orderBy('id')->get()
            ->map(fn (self $category) => [
                ...$category->only(['id', 'name', 'icon', 'tone']),
                'count' => $category->expenses_count,
                'this_month' => (int) $category->this_month,
            ])->all();
    }
}
