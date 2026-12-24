<?php

namespace App\Http\Requests\Auth;

/** Registration from the mobile app: the web's rules, plus a name for the token. */
class MobileRegisterRequest extends RegisterTravelerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'device_name' => ['required', 'string', 'max:100'],
        ];
    }
}
