<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
| Logs an account out: deletes its browser sessions AND its mobile tokens.
|
| A user can be logged in in two ways (D32): with a session (web) or with a
| token (mobile app). Every place that ends logins must end both kinds. If
| one of them only deleted the sessions, a thief holding a token would stay
| logged in after the victim changed the password. Doing it in one class
| means nobody can forget half of it.
*/
final class LoginRevoker
{
    /** Password reset, suspension: nobody stays logged in. */
    public function revokeAll(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
    }

    /*
    | Password change: every login except the one making the request.
    | That one is a session or a token, never both, so the other argument is
    | null and all logins of that kind are deleted.
    */
    public function revokeOthers(User $user, ?string $currentSessionId, ?int $currentTokenId): void
    {
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->when($currentSessionId !== null, fn ($query) => $query->where('id', '!=', $currentSessionId))
            ->delete();

        $user->tokens()
            ->when($currentTokenId !== null, fn ($query) => $query->whereKeyNot($currentTokenId))
            ->delete();
    }
}
