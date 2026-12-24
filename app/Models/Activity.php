<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the staff activity log. Rows are only ever added.
 */
#[Fillable(['user_id', 'type', 'action', 'details', 'ip_address'])]
class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'activity_log';

    /** Record something a member of staff did. Types are listed in resources/js/staff.js. */
    public static function record(User $user, string $type, string $action, string $details = ''): self
    {
        return self::create([
            'user_id' => $user->id,
            'type' => $type,
            'action' => $action,
            'details' => $details,
            'ip_address' => request()->ip(),
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
