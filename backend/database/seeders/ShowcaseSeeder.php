<?php

namespace Database\Seeders;

use App\Enums\OperatorStatus;
use App\Enums\PaymentMethod;
use App\Enums\TourStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\TourRequest;
use App\Models\Booking;
use App\Models\Category;
use App\Models\City;
use App\Models\Departure;
use App\Models\Discount;
use App\Models\Tour;
use App\Models\User;
use App\Payments\FakePaymentGateway;
use App\Services\AdminUserService;
use App\Services\BookingService;
use App\Services\DepartureService;
use App\Services\ReviewService;
use App\Services\TourService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use SplPriorityQueue;

/*
| Showcase data for the README screenshots (docs/decisions.md D27).
|
| Never part of `db:seed`: DatabaseSeeder does not call it, so `make fresh`,
| the tests and the demo accounts behave exactly as before. It runs only
| through `make showcase`, on the throwaway database
| lebanon_tourism_showcase, on top of CatalogSeeder + DemoSeeder.
|
| What it adds: about 23 published tours with photos and real descriptions
| (the 10 demo tours are rewritten, 13 are new), 4 more operators, 30
| travelers, a year of bookings with a seasonal curve, cancellations with
| wallet refunds, sold-out dates, ~60 reviews (some with photos), discounts
| in every state, and admin decisions that fill the audit log.
|
| How, and why this way:
|
|  - Every write goes through the real services (TourService,
|    DepartureService, BookingService, ReviewService, AdminUserService), as
|    in DemoSeeder. Spot counters, the wallet ledger, discount counters and
|    audit events are therefore exactly what the app itself would produce.
|    Nothing is inserted behind the services' back.
|
|  - History: the dashboards chart bookings by month of `created_at`
|    (BookingStats). So each action runs with the clock set to the moment
|    it "happened" (Carbon::setTestNow). The services read that clock for
|    `created_at`, `paid_at`, and for "has this departure started?", so a
|    booking in March for an April departure is a normal booking.
|
|  - One timeline: every list in the app is ordered by id (bookings, wallet
|    ledger, audit log). If a June booking were inserted after an August
|    one, the lists would be out of order. So the seeder first *plans*
|    every event with its time, sorts them, then runs them in that order:
|    ids and timestamps agree.
|
|  - Deterministic: one fixed random seed. Running it on a fresh showcase
|    database always gives the same data, so screenshots can be redone.
|
|  - The demo travelers (traveler@, traveler2@) are left out of the
|    history: their demo credit is dated today, so earlier bookings would
|    make their ledgers read backwards. The traveler screenshots use a
|    showcase traveler instead (see SHOWCASE_TRAVELER).
|
|  - Notifications are held back (Notification::fake()): hundreds of
|    booking and approval e-mails would bury the few that the screenshot
|    script triggers on purpose. Notifications are sent by controllers and
|    after commits, outside the rules being exercised here.
*/
class ShowcaseSeeder extends Seeder
{
    public const DATABASE = 'lebanon_tourism_showcase';

    /** The traveler whose pages are photographed (bookings, account, wallet). */
    public const SHOWCASE_TRAVELER = 'layla.haddad@example.test';

    /** Present once this seeder has run. */
    private const MARKER = 'joelle@beirut-walks.test';

    private const IMAGES = __DIR__.'/showcase/images/';

    /** The history starts here; nothing is dated after "now". */
    private const HISTORY_START = '2026-01-05 09:00:00';

    /*
    | Earliest event first. A priority queue rather than one sorted array,
    | because events schedule further events while they run (a booking
    | plans its own cancellation, an operator's sign-up the admin's decision).
    */
    private SplPriorityQueue $timeline;

    private int $seq = 0;

    private User $admin;

    /** @var array<string, User> by e-mail */
    private array $travelers = [];

    /** @var array<string, CarbonImmutable> when each traveler signed up, by e-mail */
    private array $joined = [];

    /** @var array<string, Tour> by title */
    private array $tours = [];

    /** @var array<string, array<string, mixed>> the tours.php entry, by title */
    private array $definitions = [];

    private BookingService $bookings;

    private BookingService $decliningBookings;

    private int $skipped = 0;

    public function __construct(
        private readonly TourService $tourService,
        private readonly DepartureService $departureService,
        private readonly ReviewService $reviewService,
        private readonly AdminUserService $adminUsers,
    ) {
        // Fake gateway whatever PAYMENT_GATEWAY says, as in DemoSeeder.
        $this->bookings = app()->make(BookingService::class, ['gateway' => new FakePaymentGateway]);
        $this->decliningBookings = app()->make(BookingService::class, ['gateway' => FakePaymentGateway::decliningAll()]);
    }

    public function run(): void
    {
        $this->guard();

        Notification::fake();
        mt_srand(2026);
        $this->timeline = new SplPriorityQueue;

        $this->admin = User::where('email', 'admin@lebanon-tourism.test')->firstOrFail();
        $start = CarbonImmutable::parse(self::HISTORY_START);

        $this->at($start, fn () => $this->createOperators($start));
        $this->at($start->addHours(2), fn () => $this->createDiscounts());
        $this->at($start->addDay(), fn () => $this->writeTours());
        $this->planTravelers($start);
        $this->planAdminActions();

        // Bookings and reviews need the tours and their departures, which
        // only exist once the first events have run. Run those first, then
        // plan the rest against the real departures.
        $this->runTimeline(until: $start->addDays(2));
        // Back to the real clock: planning asks "is this in the past?".
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        $this->planBookings();
        $this->runTimeline();

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        $this->command->info(sprintf(
            'Showcase: %d tours, %d bookings, %d reviews, %d audit events (%d planned bookings skipped by business rules).',
            Tour::count(), Booking::count(), DB::table('reviews')->count(), DB::table('audit_events')->count(), $this->skipped,
        ));
    }

    /*
    | The seeder writes hundreds of rows and deletes nothing, but it must
    | still never run on real data: only on the showcase database, once,
    | after the demo data.
    */
    private function guard(): void
    {
        $database = DB::connection()->getDatabaseName();
        if ($database !== self::DATABASE) {
            throw new RuntimeException("ShowcaseSeeder only runs on the '".self::DATABASE."' database (this is '{$database}'). Use `make showcase`.");
        }
        if (! User::where('email', 'admin@lebanon-tourism.test')->exists()) {
            throw new RuntimeException('Run DemoSeeder first: the showcase builds on the demo data.');
        }
        if (User::where('email', self::MARKER)->exists()) {
            throw new RuntimeException('Showcase data already present. `make showcase` rebuilds the database from scratch.');
        }
    }

    // ---------------------------------------------------------------- timeline

    private function at(CarbonImmutable $when, Closure $run): void
    {
        // SplPriorityQueue serves the *highest* priority first, so both parts
        // are negated: earliest time first, then planning order.
        $this->timeline->insert(['at' => $when, 'run' => $run], [-$when->getTimestamp(), -$this->seq++]);
    }

    /** Runs the planned events in time order, up to $until if given. */
    private function runTimeline(?CarbonImmutable $until = null): void
    {
        while (! $this->timeline->isEmpty()) {
            $event = $this->timeline->top();
            if ($until !== null && $event['at']->greaterThan($until)) {
                return;
            }
            $this->timeline->extract();

            Carbon::setTestNow($event['at']);
            CarbonImmutable::setTestNow($event['at']);
            ($event['run'])();
        }
    }

    // ------------------------------------------------------------------ people

    private function createOperators(CarbonImmutable $start): void
    {
        foreach ($this->people()['operators'] as $i => $person) {
            // Everyone signs up as "pending"; the admin's decisions are events.
            $operator = User::factory()->operator(OperatorStatus::Pending)->create([
                'name' => $person['name'], 'email' => $person['email'], 'phone' => null,
            ]);
            $operator->operatorProfile->update(['company_name' => $person['company'], 'business_phone' => self::fictionalPhone($i)]);

            $decision = $start->addDays(1 + $i)->setTime(11, 15);
            match ($person['status']) {
                'approved' => $this->at($decision, fn () => $this->adminUsers->approveOperator($this->admin, $operator)),
                'suspended' => $this->planSuspendedOperator($operator, $decision),
                'pending' => null,
            };
        }

        // The factory gives demo accounts random "+961 ..." numbers, which
        // could belong to real people. Personal phones are optional: none.
        // A business phone is required, so the demo operators get a
        // fictional one too.
        User::query()->whereIn('email', [
            'traveler@lebanon-tourism.test', 'traveler2@lebanon-tourism.test', 'unverified@lebanon-tourism.test',
            'operator@lebanon-tourism.test', 'operator2@lebanon-tourism.test', 'pending@lebanon-tourism.test', 'admin@lebanon-tourism.test',
        ])->get()->each(fn (User $user) => $user->update(['phone' => null]));
        User::query()->whereIn('email', ['operator@lebanon-tourism.test', 'operator2@lebanon-tourism.test', 'pending@lebanon-tourism.test'])
            ->with('operatorProfile')->get()
            ->each(fn (User $user, int $i) => $user->operatorProfile->update(['business_phone' => self::fictionalPhone(10 + $i)]));
    }

    /*
    | Lebanon's country code with the area code 00, which does not exist:
    | it looks like a phone number on screen and can reach nobody.
    */
    private static function fictionalPhone(int $n): string
    {
        return sprintf('+961 00 000 %03d', 100 + $n);
    }

    /*
    | Litani River Rafting: approved in January, publishes a tour, then the
    | admin archives that tour (moderation lock, D19) and suspends the
    | company in September. Two audited decisions, one locked tour.
    */
    private function planSuspendedOperator(User $operator, CarbonImmutable $approvedAt): void
    {
        $this->at($approvedAt, fn () => $this->adminUsers->approveOperator($this->admin, $operator));

        $this->at($approvedAt->addDays(3), function () use ($operator) {
            $this->tours['Litani River Rafting Day'] = $this->tourService->create($operator, $this->validatedTour([
                'title' => 'Litani River Rafting Day',
                'description' => "Rafting on the Litani river in the south, with a riverside lunch.\n\nSuitable for beginners. Wetsuits and helmets provided.",
                'meeting_point' => 'Riverside base, Arnoun road, 9:00 AM',
                'city_id' => $this->cityId('Arnoun'), 'category_id' => $this->categoryId('Adventure & Hiking'),
                'price_cents' => 4500, 'duration_days' => 1, 'status' => TourStatus::Published->value,
                'itinerary' => [['day' => 1, 'title' => 'Rafting the Litani', 'description' => 'Two hours on the river, then lunch.']],
            ]), null);
        });

        $suspension = CarbonImmutable::parse('2026-09-14 10:40:00');
        $this->at($suspension, fn () => $this->tourService->moderate($this->tours['Litani River Rafting Day'], TourStatus::Archived, $this->admin));
        $this->at($suspension->addMinutes(5), fn () => $this->adminUsers->suspendOperator($this->admin, $operator));
    }

    /*
    | Travelers sign up across the year, each with a welcome credit from the
    | admin (an audited wallet.credited event and a ledger row). Earlier
    | sign-ups are more likely, so the platform "grows".
    */
    private function planTravelers(CarbonImmutable $start): void
    {
        $now = CarbonImmutable::now();
        $span = $start->diffInDays($now->subMonth());

        foreach ($this->people()['travelers'] as $i => $person) {
            // The photographed traveler joins on day one, so their history is full.
            $joined = $person['email'] === self::SHOWCASE_TRAVELER
                ? $start->addHours(3)
                : $this->localTime($start->addDays((int) ($span * (mt_rand(0, 1000) / 1000) ** 1.6)), 8, 21);
            $this->joined[$person['email']] = $joined;

            $this->at($joined, function () use ($person) {
                $this->travelers[$person['email']] = User::factory()->create([
                    'name' => $person['name'], 'email' => $person['email'], 'phone' => null,
                ]);
            });

            // The photographed traveler pays her trips from the wallet, so
            // she gets enough credit for a year of them.
            $credit = $person['email'] === self::SHOWCASE_TRAVELER ? 150000 : [20000, 30000, 50000, 75000, 100000][mt_rand(0, 4)];
            $this->at($joined->addMinutes(mt_rand(20, 300)), fn () => $this->adminUsers->creditWallet(
                $this->admin, $this->travelers[$person['email']], $credit, 'Welcome credit',
            ));

            if (! empty($person['suspended'])) {
                $this->at($this->after($joined, '2026-10-22 16:05:00'), fn () => $this->adminUsers->suspend($this->admin, $this->travelers[$person['email']]));
            }
        }
    }

    private function planAdminActions(): void
    {
        // A second administrator joins in March.
        $this->at(CarbonImmutable::parse('2026-03-02 09:30:00'), fn () => $this->adminUsers->createAdmin(
            $this->admin, 'Rami Azar', 'rami.azar@lebanon-tourism.test',
        ));

        // Goodwill credits, with the reason in the ledger.
        $goodwill = [
            ['2026-05-18 14:20:00', 'nour.hamdan@example.test', 2500, 'Goodwill credit: guide arrived 45 minutes late'],
            ['2026-08-09 11:05:00', 'marco.bellini@example.test', 5000, 'Goodwill credit: sail cancelled for rough sea'],
            ['2026-10-03 17:45:00', self::SHOWCASE_TRAVELER, 3000, 'Thank you for your detailed review feedback'],
        ];
        foreach ($goodwill as [$when, $email, $cents, $reason]) {
            $this->at($this->after($this->joined[$email], $when), fn () => $this->adminUsers->creditWallet($this->admin, $this->travelers[$email], $cents, $reason));
        }

        // A traveler suspended by mistake and reinstated the next morning.
        $rania = 'rania.kassab@example.test';
        $suspended = $this->after($this->joined[$rania], '2026-07-11 18:30:00');
        $this->at($suspended, fn () => $this->adminUsers->suspend($this->admin, $this->travelers[$rania]));
        $this->at($suspended->addHours(15), fn () => $this->adminUsers->unsuspend($this->admin, $this->travelers[$rania]));
    }

    /** The given moment, or the day after the traveler signed up if that is later. */
    private function after(CarbonImmutable $joined, string $when): CarbonImmutable
    {
        return max(CarbonImmutable::parse($when), $joined->addDay()->setTime(10, 0));
    }

    // ---------------------------------------------------------------- catalogue

    /*
    | Discounts have no service (the admin controller writes them directly
    | after validation), so they are created like DemoSeeder does. Their
    | redemption counters move only through BookingService.
    */
    private function createDiscounts(): void
    {
        Discount::factory()->percent(15)->create([
            'code' => 'SPRING15', 'description' => '15% off spring departures',
            'starts_at' => '2026-03-01 00:00:00', 'expires_at' => '2026-05-31 23:59:59',
        ]);
        Discount::factory()->fixed(2000)->create([
            'code' => 'CEDARS20', 'description' => '$20 off, first 12 travelers only', 'max_redemptions' => 12,
        ]);
        Discount::factory()->percent(10)->create([
            'code' => 'AUTUMN10', 'description' => '10% off autumn and winter trips',
            'starts_at' => '2026-09-01 00:00:00', 'expires_at' => '2026-12-31 23:59:59',
        ]);
        Discount::factory()->percent(20)->create([
            'code' => 'PRESS20', 'description' => 'Travel press partners (paused)', 'is_active' => false,
        ]);
    }

    private function writeTours(): void
    {
        $operators = [
            'Cedars Trails' => User::where('email', 'operator@lebanon-tourism.test')->firstOrFail(),
            'Phoenician Journeys' => User::where('email', 'operator2@lebanon-tourism.test')->firstOrFail(),
            'Beirut Walks' => User::where('email', 'joelle@beirut-walks.test')->firstOrFail(),
            'Shouf Heritage Tours' => User::where('email', 'samir@shouf-heritage.test')->firstOrFail(),
        ];

        foreach (require __DIR__.'/showcase/tours.php' as $definition) {
            $this->definitions[$definition['title']] = $definition;

            if (isset($definition['demo'])) {
                // Rewrite a demo tour: same city, category, price and length.
                $tour = Tour::where('title', $definition['demo'])->firstOrFail();
                $data = [
                    'city_id' => $tour->city_id, 'category_id' => $tour->category_id,
                    'price_cents' => $tour->price_cents, 'duration_days' => $tour->duration_days,
                    'status' => $tour->status->value,
                ];
                $saved = $this->tourService->update($tour, $this->validatedTour($data + $this->tourText($definition)), $this->image($definition['image']));
            } else {
                $data = [
                    'city_id' => $this->cityId($definition['city']), 'category_id' => $this->categoryId($definition['category']),
                    'price_cents' => $definition['price_cents'], 'duration_days' => $definition['duration_days'],
                    'status' => TourStatus::Published->value,
                ];
                $saved = $this->tourService->create($operators[$definition['operator']], $this->validatedTour($data + $this->tourText($definition)), $this->image($definition['image']));
            }

            $this->tours[$saved->title] = $saved;
            $this->createDepartures($saved, $definition);
        }

        // The demo draft keeps its status, but gets a real title and text.
        $draft = Tour::where('title', 'Horsh Ehden Nature Reserve (draft)')->firstOrFail();
        $this->tourService->update($draft, $this->validatedTour([
            'title' => 'Horsh Ehden Forest Walk',
            'description' => "Horsh Ehden is a small nature reserve above Ehden, home to cedars, firs and wild orchids.\n\nWe are still testing the route with our guides. Dates will be published in spring.",
            'meeting_point' => 'Ehden main square, 9:00 AM',
            'city_id' => $draft->city_id, 'category_id' => $draft->category_id,
            'price_cents' => 5000, 'duration_days' => 1, 'status' => TourStatus::Draft->value,
            'itinerary' => [
                ['day' => 1, 'title' => 'Into the reserve', 'description' => 'A loop through cedar and fir woods with a ranger.'],
                ['day' => 1, 'title' => 'Lunch in Ehden', 'description' => 'Kibbeh and mountain salads on the square.'],
            ],
        ]), $this->image('ehden.jpg'));
    }

    /** @return array<string, mixed> the text fields of a tours.php entry, in TourRequest shape */
    private function tourText(array $definition): array
    {
        return [
            'title' => $definition['title'],
            'description' => trim(preg_replace('/^ +/m', '', $definition['description'])),
            'meeting_point' => $definition['meeting_point'],
            'itinerary' => array_map(
                fn (array $item) => ['day' => $item[0], 'title' => $item[1], 'description' => $item[2]],
                $definition['itinerary'],
            ),
        ];
    }

    /*
    | The same rules the operator form is held to, so the showcase cannot
    | contain a tour the app would refuse (price cap, itinerary days, ...).
    */
    private function validatedTour(array $data): array
    {
        $validated = Validator::make($data, (new TourRequest)->rules())->validate();

        foreach ($validated['itinerary'] as $item) {
            if ($item['day'] > $validated['duration_days']) {
                throw new RuntimeException("Itinerary day {$item['day']} is after the end of '{$validated['title']}'.");
            }
        }

        return $validated;
    }

    /*
    | A departure every second week on the tour's weekday, from January to
    | the end of February next year, only in months the tour runs
    | (season weight > 0). Dates the demo data already has are skipped.
    */
    private function createDepartures(Tour $tour, array $definition): void
    {
        $existing = $tour->departures()->get()->map(fn (Departure $departure) => $departure->starts_on->toDateString())->all();
        $date = CarbonImmutable::parse('2026-01-12')->next($definition['weekday'])->addDays(mt_rand(0, 1) * 7);
        $dates = [];

        while ($date->lessThan(CarbonImmutable::parse('2027-03-01'))) {
            if ($definition['season'][$date->month] > 0 && ! in_array($date->toDateString(), $existing, true)) {
                $dates[] = $date;
            }
            $date = $date->addWeeks(2);
        }

        $this->departureService->create($tour, $dates, $definition['capacity']);
    }

    // ---------------------------------------------------------------- bookings

    /*
    | Plans the bookings against the departures that now exist:
    |  - per departure, the number of bookings follows the tour's season
    |    weight for that month (summer by the sea, snow in the Cedars);
    |  - each is made 3 to 60 days before the departure, never in the future,
    |    by a traveler who had already signed up;
    |  - about 1 in 12 is cancelled later (refund to the wallet);
    |  - three upcoming dates are booked until sold out;
    |  - three card payments are declined (failed bookings).
    | Then the reviews, on departures that are over.
    */
    private function planBookings(): void
    {
        $now = CarbonImmutable::now();
        // The photographed traveler only has the hand-planned trips below,
        // so her pages stay readable.
        $travelerEmails = array_values(array_filter(array_keys($this->joined), fn (string $email) => $email !== self::SHOWCASE_TRAVELER));
        $planned = [];

        foreach ($this->definitions as $title => $definition) {
            $tour = $this->tours[$title];
            foreach ($tour->departures()->orderBy('starts_on')->get() as $departure) {
                $weight = $definition['season'][$departure->starts_on->month];
                // 0.22: about 300 bookings over the year in total.
                $count = $this->poisson($weight * 0.22);

                for ($i = 0; $i < $count; $i++) {
                    $at = $this->localTime(CarbonImmutable::parse($departure->starts_on)->subDays(mt_rand(3, 60)), 7, 22);
                    if ($at->greaterThan($now->subHours(2))) {
                        continue;
                    }
                    $email = $travelerEmails[mt_rand(0, count($travelerEmails) - 1)];
                    if ($this->joined[$email]->addHour()->greaterThan($at)) {
                        continue;
                    }
                    $planned[] = ['email' => $email, 'departure' => $departure, 'at' => $at, 'spots' => $this->spots()];
                }
            }
        }

        // The photographed traveler gets a full year: past trips, a refund
        // and upcoming dates (see the README "My bookings" shot).
        foreach ([
            ['Baalbek Temples & Ksara Wine Cellars', '2026-06', '2026-05-20 20:15:00', 2],
            ['Tyre & Sidon Coastal Heritage', '2026-08', '2026-07-02 13:40:00', 2],
            ['Cedars of God & Gibran Museum', '2026-10', '2026-09-08 09:05:00', 2],
            ['Beirut Food Trail: Gemmayzeh & Mar Mikhael', '2026-12', '2026-11-18 19:30:00', 2],
            ['Cedars Snowshoe Weekend', '2027-01', '2026-11-24 21:10:00', 2],
        ] as [$title, $month, $at, $spots]) {
            $departure = $this->tours[$title]->departures()->get()->first(fn (Departure $d) => $d->starts_on->format('Y-m') === $month);
            if ($departure !== null) {
                $planned[] = ['email' => self::SHOWCASE_TRAVELER, 'departure' => $departure, 'at' => CarbonImmutable::parse($at), 'spots' => $spots, 'method' => PaymentMethod::Wallet];
            }
        }

        $cancelled = [];
        foreach ($planned as $index => $booking) {
            $special = $booking['email'] === self::SHOWCASE_TRAVELER && $booking['departure']->starts_on->format('Y-m') === '2026-08';
            // Hand-planned trips are cancelled only when planned so (August).
            if ($special || (! isset($booking['method']) && mt_rand(1, 12) === 1)) {
                $cancelAt = $this->localTime($booking['at']->addDays(mt_rand(1, 10)), 8, 22);
                if ($cancelAt->lessThan(CarbonImmutable::parse($booking['departure']->starts_on)) && $cancelAt->lessThan($now)) {
                    $cancelled[$index] = $cancelAt;
                }
            }
        }

        foreach ($planned as $index => $booking) {
            $this->at($booking['at'], function () use ($booking, $index, $cancelled) {
                $made = $this->book($booking);
                if ($made !== null && isset($cancelled[$index])) {
                    $this->at($cancelled[$index], fn () => $this->bookings->cancel($made));
                }
            });
        }
        $this->planSoldOut($travelerEmails, $now);
        $this->planDeclinedCards($travelerEmails, $now);
        $this->planReviews($planned, $cancelled, $now);
    }

    /** @param array{email: string, departure: Departure, at: CarbonImmutable, spots: int, method?: PaymentMethod} $plan */
    private function book(array $plan): ?Booking
    {
        $user = $this->travelers[$plan['email']];
        $departure = $plan['departure']->fresh();
        $price = $this->tourById($departure->tour_id)->price_cents * $plan['spots'];
        $method = $plan['method'] ?? ($user->wallet->fresh()->balance_cents >= $price && mt_rand(0, 1) ? PaymentMethod::Wallet : PaymentMethod::Card);
        // Hand-planned bookings (with a fixed method) use no code: the
        // photographed traveler must still be able to apply AUTUMN10 in the
        // checkout screenshot (a code is usable once per traveler).
        $code = isset($plan['method']) ? null : $this->discountFor(CarbonImmutable::now());

        foreach ([$code, null] as $attempt) {
            try {
                return $this->bookings->book($user, $departure, $plan['spots'], $method, $attempt);
            } catch (BusinessRuleException $e) {
                // An invalid code (used up, already used): retry without one.
                // Anything else (sold out, too little credit): that traveler
                // simply did not book, as would happen in the app.
                if ($attempt === null || $e->errorCode !== 'invalid_discount') {
                    if ($method === PaymentMethod::Wallet && $e->errorCode === 'insufficient_funds') {
                        $method = PaymentMethod::Card;

                        continue;
                    }
                    $this->skipped++;

                    return null;
                }
            }
        }

        return null;
    }

    /** Roughly one booking in five uses whatever code was valid that day. */
    private function discountFor(CarbonImmutable $at): ?string
    {
        if (mt_rand(1, 5) !== 1) {
            return null;
        }

        return match (true) {
            $at->between('2026-03-01', '2026-05-31 23:59:59') => 'SPRING15',
            $at->greaterThanOrEqualTo('2026-09-01') => mt_rand(0, 1) ? 'AUTUMN10' : 'CEDARS20',
            default => mt_rand(0, 2) ? 'CEDARS20' : 'WELCOME10',
        };
    }

    private function planSoldOut(array $travelerEmails, CarbonImmutable $now): void
    {
        foreach (['Tripoli Souks & Street Food', 'Pigeon Rocks Sunset Boat Ride', 'Cedars Snowshoe Weekend'] as $n => $title) {
            $this->at($now->subDays(3 - $n)->setTime(10, 0), function () use ($title, $travelerEmails) {
                $departure = $this->tours[$title]->departures()->where('starts_on', '>', CarbonImmutable::today()->addWeek())->orderBy('starts_on')->firstOrFail();
                $guard = 0;
                while (($fresh = $departure->fresh())->available_spots > 0 && $guard++ < 30) {
                    $email = $travelerEmails[mt_rand(0, count($travelerEmails) - 1)];
                    if ($this->joined[$email]->greaterThan(CarbonImmutable::now())) {
                        continue;
                    }
                    $this->book(['email' => $email, 'departure' => $fresh, 'spots' => min($fresh->available_spots, $this->spots()), 'method' => PaymentMethod::Card]);
                }
            });
        }
    }

    private function planDeclinedCards(array $travelerEmails, CarbonImmutable $now): void
    {
        foreach (['2026-04-14 12:30:00', '2026-08-02 22:10:00', '2026-11-12 08:45:00'] as $when) {
            $this->at(CarbonImmutable::parse($when), function () use ($travelerEmails) {
                $email = $travelerEmails[mt_rand(0, count($travelerEmails) - 1)];
                $titles = array_keys($this->definitions);
                $tour = $this->tours[$titles[mt_rand(0, count($titles) - 1)]];
                $departure = $tour->departures()->where('starts_on', '>', CarbonImmutable::today()->addDays(10))->orderBy('starts_on')->first();
                if ($departure === null || ! isset($this->travelers[$email])) {
                    return;
                }
                try {
                    $this->decliningBookings->book($this->travelers[$email], $departure, 1, PaymentMethod::Card, null);
                } catch (BusinessRuleException) {
                    // Expected: the booking is now `failed` and its spot released.
                }
            });
        }
    }

    /*
    | Each review in reviews.php is given to a traveler with a booking on a
    | departure of that tour which is over by the review date, and who has
    | not reviewed the tour yet. Written 1 to 6 days after the trip.
    */
    private function planReviews(array $planned, array $cancelled, CarbonImmutable $now): void
    {
        $reviewers = [];
        foreach (require __DIR__.'/showcase/reviews.php' as $title => $reviews) {
            $candidates = array_values(array_filter($planned, fn ($p, $i) => ! isset($cancelled[$i])
                && $p['departure']->tour_id === $this->tours[$title]->id
                && CarbonImmutable::parse($p['departure']->starts_on)->addDays(8)->lessThan($now), ARRAY_FILTER_USE_BOTH));
            // Shuffled (with the fixed seed), so reviews spread over the
            // year instead of all landing on the first trips; the
            // photographed traveler still reviews their own trips first.
            shuffle($candidates);
            usort($candidates, fn ($a, $b) => ($b['email'] === self::SHOWCASE_TRAVELER) <=> ($a['email'] === self::SHOWCASE_TRAVELER));

            foreach ($reviews as [$rating, $comment, $photos]) {
                $pick = null;
                foreach ($candidates as $candidate) {
                    if (! isset($reviewers[$title][$candidate['email']])) {
                        $pick = $candidate;
                        break;
                    }
                }
                if ($pick === null) {
                    $this->command->warn("Showcase: no reviewer left for '{$title}'.");
                    break;
                }
                $reviewers[$title][$pick['email']] = true;

                $tour = $this->tours[$title];
                $at = $this->localTime(CarbonImmutable::parse($pick['departure']->starts_on)->addDays($tour->duration_days + mt_rand(0, 5)), 9, 22);
                $this->at($at, fn () => $this->review($pick['email'], $tour, $rating, $comment, $photos));
            }
        }
    }

    private function review(string $email, Tour $tour, int $rating, string $comment, array $photos): void
    {
        $user = $this->travelers[$email];
        // The booking may have been skipped by a business rule: ReviewPolicy
        // would refuse, so skip too.
        if (! $tour->bookings()->whereBelongsTo($user)->where('status', 'confirmed')->exists()) {
            return;
        }

        $data = ['rating' => $rating, 'comment' => $comment, 'photos' => array_map(fn (string $file) => $this->image($file), $photos)];
        $validated = Validator::make($data, (new StoreReviewRequest)->rules())->validate();

        $this->reviewService->create($user, $tour, ['rating' => $validated['rating'], 'comment' => $validated['comment']], $validated['photos'] ?? []);
    }

    // ----------------------------------------------------------------- helpers

    /*
    | A random time of day between two hours *in Beirut*, stored in UTC like
    | every timestamp. The pages show local time; picking hours in UTC put
    | some reviews "at 01:01" on screen.
    */
    private function localTime(CarbonImmutable $day, int $fromHour, int $toHour): CarbonImmutable
    {
        return $day->setTimezone('Asia/Beirut')->setTime(mt_rand($fromHour, $toHour), mt_rand(0, 59))->utc();
    }

    /** 1 to 4 travelers per booking, mostly couples. */
    private function spots(): int
    {
        $roll = mt_rand(1, 100);

        return match (true) {
            $roll <= 30 => 1,
            $roll <= 75 => 2,
            $roll <= 90 => 3,
            default => 4,
        };
    }

    /** Small random counts around an average (Knuth's method; mean <= 5 here). */
    private function poisson(float $mean): int
    {
        $limit = exp(-$mean);
        $k = 0;
        $p = 1.0;
        do {
            $k++;
            $p *= mt_rand() / mt_getrandmax();
        } while ($p > $limit);

        return $k - 1;
    }

    /** A real upload, so ImageUploader decodes, re-encodes and renames it. */
    private function image(string $file): UploadedFile
    {
        return new UploadedFile(self::IMAGES.$file, $file, 'image/jpeg', null, test: true);
    }

    private function tourById(int $id): Tour
    {
        foreach ($this->tours as $tour) {
            if ($tour->id === $id) {
                return $tour;
            }
        }

        throw new RuntimeException("Tour {$id} is not a showcase tour.");
    }

    private function cityId(string $name): int
    {
        return City::where('name', $name)->firstOrFail()->id;
    }

    private function categoryId(string $name): int
    {
        return Category::where('name', $name)->firstOrFail()->id;
    }

    /** @return array{operators: list<array<string, string>>, travelers: list<array<string, mixed>>} */
    private function people(): array
    {
        return require __DIR__.'/showcase/people.php';
    }
}
