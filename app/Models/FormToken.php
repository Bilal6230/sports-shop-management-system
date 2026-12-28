<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A form that was saved. When its answer gets lost on the way back, people
 * press Save again, and this makes sure it's still saved only once.
 *
 * Sales, returns, expenses and transfers keep a token of their own instead.
 */
#[Fillable(['token', 'user_id', 'content', 'saved_id'])]
class FormToken extends Model
{
    public const UPDATED_AT = null;

    /**
     * Runs `$save` unless this form was already saved. Both happen together,
     * so a form that was refused can be corrected and sent again.
     *
     * @param  callable(): ?int  $save  May return the id of what it saved.
     * @return ?int That id, also when the form is sent again.
     */
    public static function once(Request $request, callable $save): ?int
    {
        $token = $request->validate(['token' => ['required', 'string', 'size:32', 'alpha_num:ascii']])['token'];
        $content = hash('sha256', $request->path().json_encode($request->except('token')));

        return DB::transaction(function () use ($request, $token, $content, $save) {
            // Creating comes first, so a second click waits here for the first one to finish.
            $form = self::createOrFirst(['token' => $token], ['user_id' => $request->user()->id, 'content' => $content]);

            if ($form->wasRecentlyCreated) {
                $form->update(['saved_id' => $save()]);
            } elseif ($form->user_id !== $request->user()->id || $form->content !== $content) {
                throw ValidationException::withMessages(['token' => 'This was already saved, before you changed it. Close this form and check the list.']);
            }

            return $form->saved_id;
        });
    }
}
