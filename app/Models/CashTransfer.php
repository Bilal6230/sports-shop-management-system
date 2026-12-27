<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Money moved between the shop's own accounts, like cash put in the bank. The
 * shop has as much as before, so it's never income or an expense.
 */
#[Fillable(['token', 'user_id', 'from_account', 'to_account', 'amount', 'moved_on', 'note', 'cancelled_at'])]
class CashTransfer extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['moved_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function reference(): string
    {
        return sprintf('TRF-%04d', $this->id);
    }

    /** @param  array{token: string, from_account: string, to_account: string, amount: int, moved_on: string, note?: ?string}  $data */
    public static function record(User $user, array $data): self
    {
        return DB::transaction(function () use ($user, $data) {
            $transfer = self::createOrFirst(['token' => $data['token']], [...$data, 'user_id' => $user->id]);

            if ($transfer->wasRecentlyCreated) {
                Activity::record($user, 'cash', 'Moved money', $transfer->summary());
            } elseif ($transfer->user_id !== $user->id || $transfer->cancelled_at || $transfer->fill($data)->isDirty()) {
                throw ValidationException::withMessages(['transfer' => "This was already saved as {$transfer->reference()}, before you changed it. Close this and check the list."]);
            }

            return $transfer;
        });
    }

    /** Undo a transfer that was entered by mistake. */
    public function cancel(User $user): void
    {
        DB::transaction(function () use ($user) {
            if (self::whereKey($this->id)->whereNull('cancelled_at')->update(['cancelled_at' => now()])) {
                Activity::record($user, 'cash', 'Cancelled a transfer', $this->summary());
            }
        });
    }

    /** For the activity log. */
    private function summary(): string
    {
        return "{$this->reference()}: ".rs($this->amount)." from {$this->from_account} to {$this->to_account}";
    }
}
