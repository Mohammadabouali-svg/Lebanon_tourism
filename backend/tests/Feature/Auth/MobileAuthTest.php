<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Departure;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/*
| Token login for the mobile app (D32).
|
| The base TestCase makes every request look like the React app, which gives
| it a session. A phone sends no Origin header and has no session, so these
| tests remove those headers: with them, code that wrongly needs a session
| would pass here and fail on a real phone.
*/
class MobileAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->flushHeaders();
    }

    // --- Login ----------------------------------------------------------------

    public function test_a_traveler_can_log_in_and_use_the_token(): void
    {
        $user = User::factory()->create(['email' => 'maya@example.com']);

        $response = $this->login('Maya@Example.com')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.wallet_balance_cents', 0);

        $this->phone($response->json('data.token'))
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id, 'name' => 'Maya phone']);
    }

    public function test_a_traveler_can_book_with_a_token(): void
    {
        Notification::fake();
        $user = User::factory()->withBalance(100_000)->create();
        $departure = Departure::factory()->create(['capacity' => 3]);
        $departure->tour->update(['price_cents' => 5_000]);

        $this->phone($this->tokenFor($user))
            ->postJson("/api/departures/{$departure->id}/bookings", ['spots' => 2, 'payment_method' => 'wallet'])
            ->assertCreated();

        $this->assertDatabaseHas('bookings', ['user_id' => $user->id, 'departure_id' => $departure->id, 'total_cents' => 10_000]);
        $this->assertSame(2, $departure->fresh()->booked_spots);
        $this->assertSame(90_000, $user->wallet->fresh()->balance_cents);
    }

    public function test_only_a_hash_of_the_token_is_stored(): void
    {
        User::factory()->create(['email' => 'maya@example.com']);

        $secret = explode('|', $this->login()->json('data.token'), 2)[1];

        $this->assertSame(hash('sha256', $secret), DB::table('personal_access_tokens')->value('token'));
    }

    public function test_wrong_password_and_unknown_email_get_the_same_answer_as_on_the_web(): void
    {
        User::factory()->create(['email' => 'maya@example.com']);

        $wrongPassword = $this->login(password: 'nope')->assertUnprocessable()->json();
        $unknownEmail = $this->login('nobody@example.com', 'nope')->assertUnprocessable()->json();

        $this->assertSame($wrongPassword, $unknownEmail);
        $this->assertSame(__('auth.failed'), $wrongPassword['errors']['email'][0]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_failed_web_and_mobile_logins_count_towards_one_lockout(): void
    {
        User::factory()->create(['email' => 'maya@example.com']);

        for ($i = 0; $i < 3; $i++) {
            $this->web()->postJson('/api/login', ['email' => 'maya@example.com', 'password' => 'guess-'.$i])->assertUnprocessable();
        }
        for ($i = 0; $i < 2; $i++) {
            $this->phone()->login(password: 'other-'.$i)->assertUnprocessable();
        }

        // Even the correct password is refused, so switching between the two
        // endpoints does not give an attacker extra guesses.
        $this->login()->assertStatus(429);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_a_suspended_user_cannot_get_a_token(): void
    {
        User::factory()->suspended()->create(['email' => 'maya@example.com']);

        $this->login()->assertUnprocessable()->assertJsonValidationErrors(['email' => 'suspended']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    #[DataProvider('rolesWithoutMobileAccess')]
    public function test_only_travelers_can_get_a_token(string $state): void
    {
        User::factory()->{$state}()->create(['email' => 'maya@example.com']);

        $this->login()->assertUnprocessable()->assertJsonPath('code', 'mobile_travelers_only');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /** @return array<string, array{string}> */
    public static function rolesWithoutMobileAccess(): array
    {
        return ['operator' => ['operator'], 'admin' => ['admin']];
    }

    public function test_a_wrong_password_does_not_reveal_that_an_account_is_an_admin(): void
    {
        User::factory()->admin()->create(['email' => 'maya@example.com']);

        $this->login(password: 'nope')->assertUnprocessable()->assertJsonMissingPath('code');
    }

    public function test_a_device_name_is_required(): void
    {
        User::factory()->create(['email' => 'maya@example.com']);

        $this->postJson('/api/mobile/login', ['email' => 'maya@example.com', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('device_name');
    }

    // --- Registration -----------------------------------------------------------

    public function test_a_visitor_can_register_and_use_the_token(): void
    {
        Notification::fake();

        $response = $this->register(['role' => 'admin'])
            ->assertCreated()
            ->assertJsonPath('data.user.email', 'maya@example.com')
            ->assertJsonPath('data.user.email_verified', false);

        $user = User::firstWhere('email', 'maya@example.com');
        $this->assertSame(UserRole::Traveler, $user->role, 'The role sent by the client is ignored.');
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        $token = $response->json('data.token');
        $this->phone($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.id', $user->id);
        // Same rule as on the web: booking needs a verified address.
        $this->phone($token)->getJson('/api/bookings')->assertForbidden();
    }

    public function test_registration_follows_the_same_rules_as_the_web(): void
    {
        User::factory()->create(['email' => 'maya@example.com']);

        $this->register(['email' => 'MAYA@example.com', 'password' => 'short', 'device_name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'device_name']);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // --- Logout, expiry and invalid tokens ----------------------------------------

    public function test_logging_out_ends_only_this_device(): void
    {
        $user = $this->traveler();
        $phone = $this->tokenFor($user);
        $tablet = $this->tokenFor($user);

        $this->phone($phone)->postJson('/api/mobile/logout')->assertNoContent();

        $this->phone($phone)->getJson('/api/user')->assertUnauthorized();
        $this->phone($tablet)->getJson('/api/user')->assertOk();
    }

    public function test_mobile_logout_needs_a_token(): void
    {
        $this->postJson('/api/mobile/logout')->assertUnauthorized();

        // A browser session is not a token: a clear 400 instead of a crash.
        $this->web()->actingAs($this->traveler())->postJson('/api/mobile/logout')->assertStatus(400);
    }

    public function test_a_token_expires_after_thirty_days(): void
    {
        $token = $this->tokenFor($this->traveler());

        $this->travel(29)->days();
        $this->phone($token)->getJson('/api/user')->assertOk();

        // Using the token yesterday did not extend it.
        $this->travel(2)->days();
        $this->phone($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_expired_tokens_are_deleted_by_the_daily_cleanup(): void
    {
        $user = $this->traveler();
        $this->tokenFor($user);
        $this->travel(32)->days();
        $this->tokenFor($user);

        $this->artisan('sanctum:prune-expired', ['--hours' => 24])->assertSuccessful();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->artisan('schedule:list')->expectsOutputToContain('sanctum:prune-expired');
    }

    public function test_a_made_up_or_altered_token_is_refused(): void
    {
        $token = $this->tokenFor($this->traveler());

        $this->phone('1|made-up')->getJson('/api/user')->assertUnauthorized();
        $this->phone($token.'x')->getJson('/api/user')->assertUnauthorized();
    }

    // --- Suspension -----------------------------------------------------------------

    public function test_a_suspended_user_with_a_token_gets_a_clean_403(): void
    {
        $user = $this->traveler();
        $token = $this->tokenFor($user);
        // Written directly, so the token still exists: this is the second
        // barrier behind the deletion that AdminUserService does.
        $user->forceFill(['suspended_at' => now()])->save();

        $this->phone($token)->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been suspended.');
    }

    public function test_a_token_does_not_come_back_to_life_after_a_suspension(): void
    {
        $user = $this->traveler();
        $token = $this->tokenFor($user);
        $admin = User::factory()->admin()->create();

        $this->web()->actingAs($admin)->postJson("/api/admin/users/{$user->id}/suspend")->assertOk();
        $this->web()->actingAs($admin)->postJson("/api/admin/users/{$user->id}/unsuspend")->assertOk();

        $this->phone($token)->getJson('/api/user')->assertUnauthorized();
    }

    // --- Password change and reset -----------------------------------------------------

    public function test_changing_the_password_on_the_phone_keeps_only_that_phone_logged_in(): void
    {
        $user = $this->traveler();
        $phone = $this->tokenFor($user);
        $stolen = $this->tokenFor($user);
        $someoneElse = $this->tokenFor($this->traveler());
        $this->insertSession($user);

        $this->phone($phone)->putJson('/api/user/password', $this->newPassword())->assertNoContent();

        $this->phone($phone)->getJson('/api/user')->assertOk();
        $this->phone($stolen)->getJson('/api/user')->assertUnauthorized();
        $this->phone($someoneElse)->getJson('/api/user')->assertOk();
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    public function test_changing_the_password_on_the_web_revokes_every_token(): void
    {
        $user = $this->traveler();
        $token = $this->tokenFor($user);
        $this->insertSession($user);

        $this->web()->actingAs($user)->putJson('/api/user/password', $this->newPassword())->assertNoContent();

        $this->phone($token)->getJson('/api/user')->assertUnauthorized();
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    public function test_a_refused_password_change_revokes_nothing(): void
    {
        $user = $this->traveler();
        $phone = $this->tokenFor($user);
        $tablet = $this->tokenFor($user);

        $this->phone($phone)
            ->putJson('/api/user/password', ['current_password' => 'wrong'] + $this->newPassword())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->phone($tablet)->getJson('/api/user')->assertOk();
    }

    public function test_resetting_the_password_revokes_every_token(): void
    {
        Notification::fake();
        $user = $this->traveler();
        $token = $this->tokenFor($user);
        Password::sendResetLink(['email' => $user->email]);
        $resetToken = Notification::sent($user, ResetPasswordNotification::class)->first()->token;

        $this->web()->postJson('/api/reset-password', [
            'token' => $resetToken,
            'email' => $user->email,
            'password' => 'brand-new-secret',
            'password_confirmation' => 'brand-new-secret',
        ])->assertOk();

        $this->phone($token)->getJson('/api/user')->assertUnauthorized();
    }

    // --- Helpers ---------------------------------------------------------------------

    /*
    | The next request comes from a phone, with this token (or none).
    |
    | All requests of one test share an application instance, whose guards
    | remember the user they resolved. forgetGuards() gives each request the
    | fresh start it has in real life; without it a revoked token would still
    | look valid.
    */
    private function phone(?string $token = null): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $token === null ? $this : $this->withToken($token);
    }

    /** The next request comes from the React app (see TestCase::setUp). */
    private function web(): static
    {
        return $this->phone()->withHeaders(['Origin' => 'http://localhost:5173', 'Referer' => 'http://localhost:5173/']);
    }

    private function login(string $email = 'maya@example.com', string $password = 'password')
    {
        return $this->postJson('/api/mobile/login', [
            'email' => $email, 'password' => $password, 'device_name' => 'Maya phone',
        ]);
    }

    private function register(array $overrides = [])
    {
        return $this->postJson('/api/mobile/register', $overrides + [
            'name' => 'Maya Khoury',
            'email' => 'maya@example.com',
            'password' => 'correct-horse',
            'password_confirmation' => 'correct-horse',
            'device_name' => 'Maya phone',
        ]);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('Test phone')->plainTextToken;
    }

    private function insertSession(User $user): void
    {
        DB::table('sessions')->insert([
            'id' => 'other-browser', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);
    }

    /** @return array<string, string> */
    private function newPassword(): array
    {
        return [
            'current_password' => 'password',
            'password' => 'brand-new-secret',
            'password_confirmation' => 'brand-new-secret',
        ];
    }
}
