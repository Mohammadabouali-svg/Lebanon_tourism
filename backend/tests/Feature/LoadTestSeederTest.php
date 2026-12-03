<?php

namespace Tests\Feature;

use App\Enums\TourStatus;
use App\Models\Departure;
use App\Models\User;
use Database\Seeders\LoadTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/*
| The load test (tools/loadtest, docs/08 "Load testing", D28) trusts this
| seeder to set up the booking race: one bookable departure with a known
| capacity and enough funded travelers to oversubscribe it. If the fixture
| drifted (too few travelers, a draft tour, an empty wallet), the race would
| "pass" without ever racing.
*/
class LoadTestSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_load_test_seeder_creates_an_oversubscribable_race_departure(): void
    {
        $this->seed(LoadTestSeeder::class);

        $departure = Departure::with('tour')->sole();
        $this->assertSame(LoadTestSeeder::RACE_CAPACITY, $departure->capacity);
        $this->assertSame(0, $departure->booked_spots);
        $this->assertSame(TourStatus::Published, $departure->tour->status);
        $this->assertTrue($departure->starts_on->isFuture());

        $travelers = User::where('email', 'like', 'loadtest-traveler-%')->with('wallet')->get();
        $this->assertCount(LoadTestSeeder::TRAVELERS, $travelers);

        // Every traveler can pay for every attempt: a refusal in the race can
        // only be "not enough spots", never "insufficient funds".
        $neededCents = LoadTestSeeder::ATTEMPTS_PER_TRAVELER * $departure->tour->price_cents;
        foreach ($travelers as $traveler) {
            $this->assertNotNull($traveler->email_verified_at);
            $this->assertGreaterThanOrEqual($neededCents, $traveler->wallet->balance_cents);
        }

        // The race must ask for more spots than exist, or it proves nothing.
        $this->assertGreaterThan(
            LoadTestSeeder::RACE_CAPACITY,
            LoadTestSeeder::TRAVELERS * LoadTestSeeder::ATTEMPTS_PER_TRAVELER,
        );
    }

    public function test_load_test_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        // Called directly, not through `db:seed`: that command has its own
        // production prompt, and this test is about the seeder's own guard
        // (someone could call it from another seeder or from tinker).
        try {
            $this->app->make(LoadTestSeeder::class)->__invoke();
            $this->fail('The seeder ran in production.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('production', $e->getMessage());
        }

        $this->assertSame(0, User::count());
    }
}
