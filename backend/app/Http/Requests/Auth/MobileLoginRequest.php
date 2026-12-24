<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Facades\Auth;

/*
| Login from the mobile app. Extending LoginRequest keeps the web's
| protections: the same error messages and the same lockout. The failure
| counter is shared too (same key), so an attacker cannot switch between the
| web and mobile endpoints to get extra guesses.
*/
class MobileLoginRequest extends LoginRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Names the token, so its owner can tell devices apart.
            'device_name' => ['required', 'string', 'max:100'],
        ];
    }

    /*
    | once() checks the password like attempt() does, but logs the user in
    | for this request only: no session is written and no cookie is sent.
    | The phone uses its token from the next request on.
    */
    protected function attempt(array $credentials): bool
    {
        return Auth::guard('web')->once($credentials);
    }
}
