/*
 * The README's short screen recordings (see lib/recorder.mjs for how they
 * are made). Runs on the showcase database, after capture.mjs: the flows
 * change data (a booking, a cancellation, new departures, an approval),
 * and capture.mjs needs the state before them (for example the pending
 * operator for O1).
 *
 *   node record.mjs                    all four
 *   node record.mjs flow-book          only these
 *
 * Then compose-recordings.mjs frames them and writes the WebP files.
 */
import { launch, login, newContext, settle, step } from './lib/browser.mjs'
import { Recorder } from './lib/recorder.mjs'

const only = new Set(process.argv.slice(2))
const wanted = (name) => only.size === 0 || only.has(name)
const VIDEO = { viewport: { width: 1280, height: 800 }, scale: 1 }

const browser = await launch()

/** A logged-in page, with the recorder started on `path`. */
async function setUp(email, name, path) {
  const context = await newContext(browser, VIDEO)
  const page = await context.newPage()
  await login(page, email)
  await page.goto('http://localhost:5173' + path)
  await settle(page)
  const rec = new Recorder(page, name)
  await rec.start()
  await rec.frame(900)
  return { context, page, rec }
}

// 1. Search, open a tour, book it with a discount code, paid from the wallet.
//    WELCOME10, not AUTUMN10: a code works once per traveler, and the
//    checkout screenshot (T5/T7) already used AUTUMN10.
if (wanted('flow-book')) {
  step('flow-book')
  const { context, page, rec } = await setUp('layla.haddad@example.test', 'flow-book', '/')
  await rec.type(page.getByPlaceholder('Where do you want to go?'), 'cedars')
  await rec.click(page.getByRole('button', { name: 'Search tours' }), { then: () => page.waitForURL('**/tours?**') })
  await rec.click(page.getByRole('link', { name: /Cedars of God & Gibran Museum/ }).first(), { then: () => page.waitForURL('**/tours/*') })
  await rec.scrollTo(page.getByRole('heading', { name: 'Itinerary' }))
  await rec.frame(700)
  // exact: a plain 'Book' would also match "My bookings" in the navbar.
  await rec.click(page.getByRole('link', { name: 'Book', exact: true }).first(), { then: () => page.waitForURL('**/book') })
  await rec.click(page.getByLabel('One traveler more'), { then: () => page.locator('aside').getByText(/× 2/).waitFor() })
  await rec.type(page.getByLabel('Discount code'), 'WELCOME10')
  await rec.click(page.getByRole('button', { name: 'Apply' }), {
    then: async () => {
      await page.locator('aside').getByText(/Discount \(WELCOME10/).waitFor()
      await page.waitForFunction(() => !document.querySelector('aside .opacity-60'))
    },
    hold: 1400,
  })
  await rec.click(page.getByRole('button', { name: /^Confirm and pay/ }), { then: () => page.waitForURL('**/bookings'), hold: 2600 })
  await rec.finish()
  await context.close()
}

// 2. Cancel that booking; the refund appears in the wallet history.
if (wanted('flow-cancel')) {
  step('flow-cancel')
  const { context, page, rec } = await setUp('layla.haddad@example.test', 'flow-cancel', '/bookings')
  await rec.click(page.getByRole('button', { name: 'Cancel booking' }).first(), { hold: 1600 })
  await rec.click(page.getByRole('dialog').getByRole('button', { name: 'Cancel booking' }), {
    then: () => page.getByText('Cancelled').first().waitFor(),
    hold: 1400,
  })
  // The navbar links to the account page with the traveler's first name.
  await rec.click(page.getByRole('link', { name: 'Layla', exact: true }), { then: () => page.waitForURL('**/account') })
  await rec.scrollTo(page.getByText(/Refund for cancelled booking/).first())
  await rec.frame(2600)
  await rec.finish()
  await context.close()
}

// 3. An operator adds six weekly dates in one go.
if (wanted('flow-dates')) {
  step('flow-dates')
  const { context, page, rec } = await setUp('operator@lebanon-tourism.test', 'flow-dates', '/operator/tours')
  await rec.click(page.getByRole('row', { name: /Monasteries of the Holy Valley/ }).getByRole('link', { name: 'Edit' }), {
    then: () => page.waitForURL('**/edit'),
  })
  await rec.scrollTo(page.getByLabel('First date'))
  await rec.moveTo(page.getByLabel('First date'))
  await page.getByLabel('First date').fill('2027-04-04')
  await rec.frame(600)
  await rec.type(page.getByLabel('Group size'), '14')
  await rec.type(page.getByLabel('Repeat weekly for'), '6')
  await rec.click(page.getByRole('button', { name: 'Add', exact: true }), { then: () => page.getByText('6 dates added.').waitFor(), hold: 1200 })
  await rec.scrollTo(page.getByText(/4 Apr 2027/).first())
  await rec.frame(2600)
  await rec.finish()
  await context.close()
}

// 4. An administrator approves a company; the audit log records it.
if (wanted('flow-approve')) {
  step('flow-approve')
  const { context, page, rec } = await setUp('admin@lebanon-tourism.test', 'flow-approve', '/admin/operators')
  const row = page.getByRole('row', { name: /Tarek Fakhoury/ })
  await rec.click(row.getByRole('button', { name: 'Approve' }), { then: () => row.getByText(/approved/i).waitFor(), hold: 1400 })
  await rec.click(page.getByRole('link', { name: 'Audit log' }), { then: () => page.waitForURL('**/admin/audit'), hold: 2800 })
  await rec.finish()
  await context.close()
}

await browser.close()
