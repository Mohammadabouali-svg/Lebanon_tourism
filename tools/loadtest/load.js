// Load test (docs/08-testing.md "Load testing", docs/decisions.md D28).
//
// Run it with `make loadtest` (tools/loadtest/loadtest.sh), never by hand
// against your dev database: the race books real spots.
//
// Two scenarios run at the same time:
//
//   browse  guests read the catalogue, search and open tour pages, ramping up
//           to BROWSE_VUS virtual users. Pass/fail: 95th percentile latency
//           under P95_MS and fewer than 1% failed requests.
//
//   race    LoadTestSeeder's 10 travelers log in, then each fires
//           ATTEMPTS booking requests for 1 spot AT ONCE (http.batch) at the
//           same departure. 10 x 3 = 30 requests for 15 spots. Pass/fail:
//           exactly 15 confirmed, the rest refused with `not_enough_spots`,
//           nothing else. loadtest.sh then checks the database itself.
//
// Rate limits are respected, not loosened: 10 logins (limit 10/min per IP)
// and 3 bookings per traveler (limit 10/min per user).

import http from 'k6/http';
import exec from 'k6/execution';
import { check, sleep } from 'k6';
import { Counter } from 'k6/metrics';

const BASE = __ENV.BASE_URL || 'http://nginx';
// Sanctum only starts a session for requests from a stateful origin
// (SANCTUM_STATEFUL_DOMAINS), exactly like the React app's requests.
const ORIGIN = __ENV.ORIGIN || 'http://localhost:5173';
const DEPARTURE_ID = __ENV.DEPARTURE_ID;
const TRAVELERS = Number(__ENV.TRAVELERS || 10);
const ATTEMPTS = Number(__ENV.ATTEMPTS || 3);
const CAPACITY = Number(__ENV.CAPACITY || 15);
const BROWSE_VUS = Number(__ENV.BROWSE_VUS || 20);
const P95_MS = Number(__ENV.P95_MS || 1500);

const confirmed = new Counter('race_confirmed');
const refusedFull = new Counter('race_refused_full');
const unexpected = new Counter('race_unexpected');

export const options = {
  scenarios: {
    browse: {
      executor: 'ramping-vus',
      exec: 'browse',
      startVUs: 0,
      stages: [
        { duration: '20s', target: BROWSE_VUS },
        { duration: '60s', target: BROWSE_VUS },
        { duration: '10s', target: 0 },
      ],
    },
    race: {
      executor: 'per-vu-iterations',
      exec: 'race',
      vus: TRAVELERS,
      iterations: 1,
      // Starts while browsing is at full load: the locks are tested under
      // pressure, not on an idle server.
      startTime: '25s',
      maxDuration: '3m',
    },
  },
  thresholds: {
    'http_req_duration{scenario:browse}': [`p(95)<${P95_MS}`],
    'http_req_failed{scenario:browse}': ['rate<0.01'],
    race_confirmed: [`count==${CAPACITY}`],
    race_refused_full: [`count==${TRAVELERS * ATTEMPTS - CAPACITY}`],
    race_unexpected: ['count==0'],
  },
};

const headers = { Accept: 'application/json', Origin: ORIGIN, Referer: `${ORIGIN}/` };

export function setup() {
  if (!DEPARTURE_ID) {
    exec.test.abort('DEPARTURE_ID is not set: run the test through tools/loadtest/loadtest.sh');
  }
  const res = http.get(`${BASE}/api/tours`, { headers });
  const ids = res.json('data.#.id');
  if (!ids || ids.length === 0) {
    exec.test.abort(`No tours to browse (GET /api/tours answered ${res.status})`);
  }
  return { tourIds: ids };
}

const searches = ['cedar', 'hike', 'byblos', 'wine', 'beirut'];

export function browse(data) {
  const id = data.tourIds[Math.floor(Math.random() * data.tourIds.length)];
  const term = searches[Math.floor(Math.random() * searches.length)];

  const responses = http.batch([
    ['GET', `${BASE}/api/tours`, null, { headers, tags: { name: 'catalogue' } }],
    ['GET', `${BASE}/api/tours?search=${term}`, null, { headers, tags: { name: 'search' } }],
  ]);
  responses.forEach((r) => check(r, { 'catalogue 200': (x) => x.status === 200 }));

  const tour = http.get(`${BASE}/api/tours/${id}`, { headers, tags: { name: 'tour page' } });
  check(tour, { 'tour page 200': (r) => r.status === 200 });

  sleep(1 + Math.random()); // a person reads the page before clicking on
}

function xsrfToken() {
  const cookies = http.cookieJar().cookiesForURL(BASE);
  return decodeURIComponent((cookies['XSRF-TOKEN'] || [''])[0]);
}

export function race() {
  // iterationInTest is 0..TRAVELERS-1 here: one traveler per virtual user.
  const n = exec.scenario.iterationInTest + 1;
  const email = `loadtest-traveler-${String(n).padStart(2, '0')}@lebanon-tourism.test`;

  http.get(`${BASE}/sanctum/csrf-cookie`, { headers });
  const login = http.post(
    `${BASE}/api/login`,
    JSON.stringify({ email, password: 'password' }),
    { headers: { ...headers, 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() } },
  );
  if (!check(login, { 'login 200': (r) => r.status === 200 })) {
    unexpected.add(ATTEMPTS, { reason: `login ${login.status}` });
    return;
  }

  // Login regenerates the session and the CSRF token: read it again.
  const bookingHeaders = { ...headers, 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() };
  const body = JSON.stringify({ spots: 1, payment_method: 'wallet' });
  const requests = Array.from({ length: ATTEMPTS }, () => [
    'POST', `${BASE}/api/departures/${DEPARTURE_ID}/bookings`, body,
    // Generous: on a slow dev machine the 30 bookings queue behind each
    // other for PHP workers. A timeout here would be the machine, not a bug.
    { headers: bookingHeaders, tags: { name: 'book' }, timeout: '120s' },
  ]);

  for (const r of http.batch(requests)) {
    let code = null;
    try { code = r.json('code'); } catch (e) { /* not JSON */ }

    if (r.status === 201) {
      confirmed.add(1);
    } else if (r.status === 422 && code === 'not_enough_spots') {
      refusedFull.add(1);
    } else {
      unexpected.add(1, { reason: `${r.status} ${code}` });
      console.error(`unexpected booking answer for ${email}: ${r.status} ${r.body}`);
    }
  }
}
