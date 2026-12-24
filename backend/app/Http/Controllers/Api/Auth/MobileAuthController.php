<?php

namespace App\Http\Controllers\Api\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MobileLoginRequest;
use App\Http\Requests\Auth\MobileRegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\MobileTokenService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/*
| Login for the mobile app, with a token instead of a session (D32).
|
| Cookies and CSRF tokens protect browsers. An app has neither problem: it
| keeps the token in the phone's secure storage, where no web page's script
| can reach it, and nothing attaches it to a request automatically.
|
| These are separate endpoints so that the web login (SessionController)
| never returns a token: JavaScript in the page could read it.
*/
class MobileAuthController extends Controller
{
    public function __construct(private readonly MobileTokenService $tokens) {}

    public function login(MobileLoginRequest $request): JsonResponse
    {
        $request->authenticate();

        $user = $request->user();

        if ($user->isSuspended()) {
            throw ValidationException::withMessages(['email' => 'This account has been suspended.']);
        }

        return $this->tokenResponse($user, $request->validated('device_name'), 200);
    }

    public function register(MobileRegisterRequest $request): JsonResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password', 'phone']));
        // Never taken from the request, as in RegistrationController.
        $user->role = UserRole::Traveler;
        $user->save();

        // Laravel listens for this event and sends the verification e-mail.
        event(new Registered($user));

        return $this->tokenResponse($user, $request->validated('device_name'), 201);
    }

    /** Ends the login of this device only; other phones and browsers stay logged in. */
    public function logout(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();

        // A browser with a session cookie also passes `auth:sanctum`, but it
        // has no token to delete. Its logout is POST /api/logout.
        abort_unless($token instanceof PersonalAccessToken, 400, 'This request did not use a mobile token.');

        $token->delete();

        return response()->noContent();
    }

    private function tokenResponse(User $user, string $deviceName, int $status): JsonResponse
    {
        return response()->json(['data' => [
            'token' => $this->tokens->issue($user, $deviceName),
            'user' => UserResource::make($user->load('operatorProfile', 'wallet')),
        ]], $status);
    }
}
