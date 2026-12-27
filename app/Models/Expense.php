<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Money spent on running the shop. It leaves the account it was paid from the
 * moment it's saved, because CashLedger reads these rows.
 *
 * Deleting one only marks it, so the money can always be traced.
 */
#[Fillable(['token', 'expense_category_id', 'user_id', 'description', 'amount', 'account', 'spent_on', 'note', 'cancelled_at'])]
class Expense extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['spent_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    /** @return BelongsTo<ExpenseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeLive(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /**
     * 0 is this month, 1 the month before it, and so on.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInMonth(Builder $query, int $monthsAgo): void
    {
        $start = today()->startOfMonth()->subMonths($monthsAgo);

        $query->where('spent_on', '>=', $start->toDateString())->where('spent_on', '<', $start->addMonth()->toDateString());
    }

    public function reference(): string
    {
        return sprintf('EXP-%04d', $this->id);
    }

    /** @param  array{token: string, expense_category_id: int, description: string, amount: int, account: string, spent_on: string, note?: ?string}  $data */
    public static function record(User $user, array $data): self
    {
        return DB::transaction(function () use ($user, $data) {
            // Creating comes first, so a second click fails on the token instead of saving it twice.
            $expense = self::createOrFirst(['token' => $data['token']], [...$data, 'user_id' => $user->id]);

            if ($expense->wasRecentlyCreated) {
                Activity::record($user, 'expense', 'Added an expense', $expense->summary());
            } elseif ($expense->user_id !== $user->id || $expense->cancelled_at || $expense->fill($data)->isDirty()) {
                throw ValidationException::withMessages(['expense' => "This was already saved as {$expense->reference()}, before you changed it. Close this and edit that expense."]);
            }

            return $expense;
        });
    }

    /** @param  array{expense_category_id: int, description: string, amount: int, account: string, spent_on: string, note?: ?string}  $data */
    public function change(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $expense = $this->lockLive();
            $before = $expense->summary();

            if ($expense->fill($data)->isDirty()) {
                $expense->save();
                Activity::record($user, 'expense', 'Changed an expense', mb_strimwidth($expense->unsetRelation('category')->summary()." (was {$before})", 0, 250, '…'));
            }
        });
    }

    public function remove(User $user): void
    {
        DB::transaction(function () use ($user) {
            $expense = $this->lockLive();
            $expense->update(['cancelled_at' => now()]);
            Activity::record($user, 'expense', 'Deleted an expense', $expense->summary());
        });
    }

    private function lockLive(): self
    {
        $expense = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

        if ($expense->cancelled_at) {
            throw ValidationException::withMessages(['expense' => "{$expense->reference()} was already deleted."]);
        }

        return $expense;
    }

    /** For the activity log. */
    private function summary(): string
    {
        return mb_strimwidth("{$this->reference()}: ".rs($this->amount)." from {$this->account}, {$this->category?->name}, {$this->spent_on->format('j M Y')}, {$this->description}", 0, 250, '…');
    }
}
