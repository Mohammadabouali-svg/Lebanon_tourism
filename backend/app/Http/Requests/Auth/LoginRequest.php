<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ];
    }

    /*
    | Checks the credentials, with brute-force protection.
    |
    | - After 5 failed attempts for the same e-mail + IP, further attempts are
    |   refused for a while (RateLimiter).
    | - The error never says whether the e-mail exists or the password was
    |   wrong. Different messages would let an attacker find out which
    |   e-mails have accounts ("user enumeration").
    */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'email' => $this->string('email')->trim()->lower()->value(),
            'password' => $this->string('password')->value(),
        ];

        if (! $this->attempt($credentials)) {
            RateLimiter::hit($this->throttleKey(), decaySeconds: 60);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Checks the password and starts the login. MobileLoginRequest replaces
     * only this step, so both logins share the lockout and messages above.
     *
     * @param  array{email: string, password: string}  $credentials
     */
    protected function attempt(array $credentials): bool
    {
        return Auth::guard('web')->attempt($credentials, $this->boolean('remember'));
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->throttleKey())]),
        ])->status(429);
    }

    private function throttleKey(): string
    {
        return Str::transliterate($this->string('email')->trim()->lower()->value().'|'.$this->ip());
    }
}
