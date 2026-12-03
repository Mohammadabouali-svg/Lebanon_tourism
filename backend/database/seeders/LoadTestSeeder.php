<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\Departure;
use App\Models\Tour;
use App\Models\User;
use App\Services\WalletService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use RuntimeException;

/*
| The fixture for the booking race of the load test (tools/loadtest,
| docs/08 "Load testing", D28). It only ever runs on the throwaway database
| lebanon_tourism_load, after CatalogSeeder and DemoSeeder.
|
|   - one approved operator with one published tour and ONE departure of
|     RACE_CAPACITY spots, the departure every virtual user fights over;
|   - TRAVELERS verified travelers, loadtest-traveler-01@... (password
|     "password"), each with enough wallet credit for every attempt.
|
| TRAVELERS x ATTEMPTS_PER_TRAVELER is larger than RACE_CAPACITY on purpose:
| some bookings MUST be refused, and the run checks that exactly
| RACE_CAPACITY succeeded and that the counter matches the bookings.
|
| TRAVELERS stays at 10 because logins are limited to 10 a minute per IP
| (the `auth` rate limiter), and every virtual user logs in from the same
| k6 container. The test works within the limits; it never loosens them.
|
| Credit goes through WalletService, so the ledger matches the balances,
| like in DemoSeeder.
*/
class LoadTestSeeder extends Seeder
{
    public const TRAVELERS = 10;

    public const ATTEMPTS_PER_TRAVELER = 3;

    public const RACE_CAPACITY = 15;

    private const PRICE_CENTS = 5000;

    public function __construct(
        private readonly WalletService $wallets,
    ) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('LoadTestSeeder creates accounts with a known password and never runs in production.');
        }

        $operator = User::factory()->operator()->create([
            'name' => 'Load Test Operator',
            'email' => 'loadtest-operator@lebanon-tourism.test',
        ]);

        $tour = Tour::factory()->for($operator, 'operator')->create([
            'title' => 'Load test race tour',
            'city_id' => City::query()->value('id') ?? City::factory(),
            'category_id' => Category::query()->value('id') ?? Category::factory(),
            'price_cents' => self::PRICE_CENTS,
        ]);

        Departure::factory()->for($tour)->create([
            'starts_on' => CarbonImmutable::today()->addDays(60)->toDateString(),
            'capacity' => self::RACE_CAPACITY,
        ]);

        // A little more than needed, so a later change of price or attempts
        // that forgets the credit shows up as a seeder test failure, not as
        // a mysterious "insufficient funds" in the middle of a race.
        $creditCents = self::ATTEMPTS_PER_TRAVELER * self::PRICE_CENTS * 2;

        for ($i = 1; $i <= self::TRAVELERS; $i++) {
            $traveler = User::factory()->create([
                'name' => sprintf('Load Traveler %02d', $i),
                'email' => sprintf('loadtest-traveler-%02d@lebanon-tourism.test', $i),
            ]);

            $this->wallets->credit($traveler->wallet, $creditCents, 'Load test credit');
        }
    }
}
