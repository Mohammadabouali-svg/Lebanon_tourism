<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;

/*
| Issues login tokens for the mobile app (D32).
|
| Only travelers get one: the app has no operator or admin screens, and a
| stolen admin token would be the most damaging of all. The rule is checked
| here, where tokens are created, so no endpoint can hand one out without it.
| Callers must have verified the password first; otherwise the error would
| tell a stranger which addresses belong to operators and admins.
|
| The lifetime is not set here but once for all tokens: `expiration` in
| config/sanctum.php.
*/
final class MobileTokenService
{
    /**
     * @return string the token in plain text. Only its hash is stored, so
     *                this is the only moment it can be read.
     *
     * @throws BusinessRuleException mobile_travelers_only
     */
    public function issue(User $user, string $deviceName): string
    {
        if (! $user->isTraveler()) {
            throw BusinessRuleException::mobileTravelersOnly();
        }

        return $user->createToken($deviceName)->plainTextToken;
    }
}
