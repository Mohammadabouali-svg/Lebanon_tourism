<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\WalletTransactionResource;
use App\Services\LoginRevoker;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class ProfileController extends Controller
{
    /** GET /api/user: who is logged in? The React app calls this on start-up. */
    public function show(Request $request): UserResource
    {
        return UserResource::make($request->user()->load('operatorProfile', 'wallet'));
    }

    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $user->update($request->validated());

        return UserResource::make($user->load('operatorProfile', 'wallet'));
    }

    public function updatePassword(UpdatePasswordRequest $request, LoginRevoker $logins): Response
    {
        $user = $request->user();
        $token = $user->currentAccessToken();

        // Sign out every *other* browser and phone where this account is
        // logged in. This request came from a browser (session) or from the
        // mobile app (token); that one login is kept (D32). One transaction,
        // so the password never changes while an old login survives.
        DB::transaction(function () use ($request, $logins, $user, $token): void {
            $user->update(['password' => $request->validated('password')]);
            $logins->revokeOthers(
                $user,
                currentSessionId: $request->hasSession() ? $request->session()->getId() : null,
                currentTokenId: $token instanceof PersonalAccessToken ? $token->id : null,
            );
        });

        return response()->noContent();
    }

    /** The wallet balance and its most recent ledger entries. */
    public function wallet(Request $request): AnonymousResourceCollection
    {
        $wallet = $request->user()->wallet;

        return WalletTransactionResource::collection(
            $wallet->transactions()->latest('id')->paginate(20),
        )->additional(['balance_cents' => $wallet->balance_cents]);
    }
}
