/*
 * What each final image is: layout, role pill, title and subtitle.
 * The README embeds docs/screenshots/<file>.webp; the alt text there
 * repeats the title.
 *
 * layout:
 *   browser  one raw shot in a browser frame (address bar = the route)
 *   detail   a small element, zoomed, on a card with a thin highlight
 *   phones   several mobile shots side by side in phone frames
 *   mails    several e-mails side by side in a mail-client frame
 *   hero     the README banner
 */
export const shots = [
  { file: 'hero', layout: 'hero', raws: ['T1', 'D1', 'M2'] },

  // Traveler
  { file: 'traveler-home', layout: 'browser', raw: 'T1', role: 'Guest', title: 'Discover Lebanon', subtitle: 'Small-group tours by approved local operators, with the next departures up front.' },
  { file: 'traveler-search', layout: 'browser', raw: 'T2', role: 'Guest', title: 'Search and filter', subtitle: 'Region, city, category, length, price and rating. Every filter lives in the URL.' },
  { file: 'traveler-tour', layout: 'browser', raw: 'T3', role: 'Guest', title: 'Everything before you book', subtitle: 'Photos, itinerary, meeting point, upcoming dates and the spots left on each.' },
  { file: 'traveler-reviews', layout: 'detail', raw: 'T4', role: 'Guest', title: 'Reviews from people who went', subtitle: 'Only travelers with a confirmed booking can review a tour, once, with up to 3 photos.' },
  { file: 'traveler-checkout', layout: 'browser', raw: 'T5', role: 'Traveler', title: 'Book in a few clicks', subtitle: 'Choose travelers, apply a code, pay from the wallet or by card.' },
  { file: 'traveler-quote', layout: 'detail', raw: 'T6', role: 'Traveler', title: 'Prices come from the server', subtitle: 'The quote and the booking share one pricing service. The browser only says what it wants.' },
  { file: 'traveler-bookings', layout: 'browser', raw: 'T7', role: 'Traveler', title: 'Your trips in one place', subtitle: 'Upcoming, past and cancelled bookings with references, payment and discounts.' },
  { file: 'traveler-cancel', layout: 'browser', raw: 'T8', role: 'Traveler', title: 'Cancel up to the day before', subtitle: 'The full amount goes back to the wallet as travel credit, and the spots are released.' },
  { file: 'traveler-review-form', layout: 'detail', raw: 'T9', role: 'Traveler', title: 'Write a review with photos', subtitle: 'Every photo is decoded and re-encoded on the server before it is stored.' },
  { file: 'traveler-account', layout: 'browser', raw: 'T10', role: 'Traveler', title: 'Account and wallet', subtitle: 'Profile, password, a confirmed e-mail change and the full wallet history.' },
  { file: 'traveler-wallet', layout: 'detail', raw: 'T11', role: 'Traveler', title: 'An append-only wallet ledger', subtitle: 'Every credit, payment and refund is a row that is never edited or deleted.' },
  { file: 'mobile', layout: 'phones', raws: ['M1', 'M2', 'M3'], role: 'Traveler', title: 'Made for the phone in your pocket', subtitle: 'The same app on a 390 px screen: browse, read, book.' },
  { file: 'operator-register', layout: 'browser', raw: 'A0', role: 'Guest', title: 'Companies register too', subtitle: 'Operators sign up with their company details and wait for an administrator.' },

  // Operator
  { file: 'operator-pending', layout: 'browser', raw: 'O1', role: 'Operator', title: 'Reviewed before publishing', subtitle: 'A new operator sees this until an administrator approves the company.' },
  { file: 'operator-dashboard', layout: 'browser', raw: 'O2', role: 'Operator', title: 'The season at a glance', subtitle: 'Bookings, travelers and revenue per month, and how full the next departures are.' },
  { file: 'operator-tours', layout: 'browser', raw: 'O3', role: 'Operator', title: 'Manage your tours', subtitle: 'Drafts stay private until you publish them.' },
  { file: 'operator-editor', layout: 'browser', raw: 'O4', role: 'Operator', title: 'One form for the whole tour', subtitle: 'Photo, description, meeting point, a day-by-day itinerary and the departures.' },
  { file: 'operator-departures', layout: 'detail', raw: 'O5', role: 'Operator', title: 'A season of dates in one go', subtitle: 'Add a date, or repeat it weekly for up to 26 weeks. Dates with bookings are protected.' },
  { file: 'operator-validation', layout: 'detail', raw: 'O7', role: 'Operator', title: 'Validation from the API', subtitle: 'Laravel decides what is valid; the form shows its messages next to the field.' },
  { file: 'operator-bookings', layout: 'browser', raw: 'O6', role: 'Operator', title: 'Bookings, exportable', subtitle: 'Filter by tour and status, then download a CSV.' },

  // Admin
  { file: 'admin-dashboard', layout: 'browser', raw: 'D1', role: 'Admin', title: 'The whole platform', subtitle: 'Totals and monthly revenue, computed in SQL by the same query object as the operator dashboard.' },
  { file: 'admin-users', layout: 'browser', raw: 'D2', role: 'Admin', title: 'Users, suspensions and credits', subtitle: 'Accounts are suspended, never deleted. Wallet credits go through the ledger.' },
  { file: 'admin-operators', layout: 'browser', raw: 'D3', role: 'Admin', title: 'Operator approvals', subtitle: 'Approve or suspend a company; its tours disappear from the site at once when suspended.' },
  { file: 'admin-tours', layout: 'browser', raw: 'D4', role: 'Admin', title: 'Tour moderation', subtitle: 'An archived tour is locked: its operator cannot publish it again.' },
  { file: 'admin-bookings', layout: 'browser', raw: 'D5', role: 'Admin', title: 'Every booking', subtitle: 'Confirmed, cancelled and failed payments, searchable and exportable.' },
  { file: 'admin-discounts', layout: 'browser', raw: 'D6', role: 'Admin', title: 'Discount codes', subtitle: 'Percent or fixed, with dates, usage limits and an on/off switch.' },
  { file: 'admin-catalog', layout: 'browser', raw: 'D7', role: 'Admin', title: 'The catalogue', subtitle: 'Regions, cities and categories, protected while tours use them.' },
  { file: 'admin-audit', layout: 'browser', raw: 'D8', role: 'Admin', title: 'Every admin action, recorded', subtitle: 'An append-only audit log: who did what to whom, and what changed.' },

  // E-mails
  { file: 'emails-trips', layout: 'mails', raws: ['mail-verify', 'mail-reset', 'mail-booking'], role: 'E-mail', title: 'E-mails that matter', subtitle: 'Queued, sent after the database commits, readable in Mailpit during development.' },
  { file: 'emails-account', layout: 'mails', raws: ['mail-approved', 'mail-change-confirm', 'mail-changed'], role: 'E-mail', title: 'Account e-mails', subtitle: 'Operator approval, and an e-mail change confirmed from the new inbox with a note to the old one.' },
]
