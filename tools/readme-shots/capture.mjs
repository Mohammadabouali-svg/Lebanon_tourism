/*
 * Capture: the raw screenshots for the README, from the running app on
 * the showcase database (make showcase first). Writes out/raw/<id>.png and
 * out/raw/manifest.json (the route of each shot, for the address bar).
 *
 *   node capture.mjs            every shot
 *   node capture.mjs T5 D2      only these ids (their setup steps still run)
 *
 * The order matters. Some steps change data, on the throwaway database
 * only: a booking is made (T7), an operator is approved (after D3), a
 * traveler confirms an e-mail change, someone registers, a password reset
 * is requested. Each of these runs after the shots that need the state
 * before it, and the e-mails they trigger are the ones photographed in
 * Mailpit (E1, E2).
 *
 * Nothing here decides how a picture looks in the README; compose.mjs does.
 */
import { mkdir, readFile, writeFile } from 'node:fs/promises'
import { APP, MAILPIT, PASSWORD, goto, launch, login, newContext, settle, step } from './lib/browser.mjs'

const OUT = new URL('./out/raw/', import.meta.url).pathname
const PHOTOS = process.env.PHOTOS_DIR ?? '/photos'
const only = new Set(process.argv.slice(2))
const manifest = {}

const LAYLA = 'layla.haddad@example.test'
const OMAR = 'omar.khalil@example.test'

await mkdir(OUT, { recursive: true })
try {
  Object.assign(manifest, JSON.parse(await readFile(OUT + 'manifest.json', 'utf8')))
} catch {
  // First run: no manifest yet.
}

const wanted = (id) => only.size === 0 || only.has(id)
/** A whole section (one role) runs only if one of its shots is wanted. */
const section = (...ids) => ids.some(wanted)

/*
 * One screenshot.
 *   frame: 'viewport' (what a visitor sees first), 'full' (whole page, cut
 *   at maxHeight CSS pixels), or a locator (that element, plus padding).
 */
async function shot(page, id, { frame = 'viewport', maxHeight = 1800, pad = 16, route } = {}) {
  if (!wanted(id)) return
  await settle(page)
  const path = `${OUT}${id}.png`

  if (frame === 'viewport') {
    await page.evaluate(() => window.scrollTo(0, 0))
    await page.screenshot({ path })
  } else if (frame === 'full') {
    const height = await page.evaluate(() => document.documentElement.scrollHeight)
    const width = page.viewportSize().width
    await page.screenshot({ path, fullPage: true, clip: { x: 0, y: 0, width, height: Math.min(height, maxHeight) } })
  } else {
    await frame.scrollIntoViewIfNeeded()
    const box = await frame.boundingBox()
    const scrollY = await page.evaluate(() => window.scrollY)
    await page.screenshot({
      path,
      fullPage: true,
      clip: { x: Math.max(0, box.x - pad), y: Math.max(0, box.y + scrollY - pad), width: box.width + 2 * pad, height: box.height + 2 * pad },
    })
  }

  manifest[id] = { route: route ?? new URL(page.url()).pathname + new URL(page.url()).search }
  // Saved after every shot: a failure later in the run keeps what was taken.
  await writeFile(OUT + 'manifest.json', JSON.stringify(manifest, null, 2))
  console.log('shot', id)
}

/*
 * Read-only API lookups (GET) from inside the logged-in page. Retried a
 * few times: on a slow machine nginx sometimes answers a 502/504 HTML page
 * (for example right after the computer wakes up).
 */
async function api(page, path) {
  for (let attempt = 1; ; attempt++) {
    step(`GET /api${path}`)
    const result = await page.evaluate(async (p) => {
      const response = await fetch('/api' + p, { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(90_000) })
      return response.ok ? { body: await response.json() } : { status: response.status }
    }, path)
    if (result.body) return result.body
    if (attempt === 3) throw new Error(`GET /api${path} answered ${result.status} three times`)
    await new Promise((resolve) => setTimeout(resolve, 10_000))
  }
}

async function tourId(page, title) {
  const { data } = await api(page, '/tours?search=' + encodeURIComponent(title))
  const tour = data.find((t) => t.title === title)
  if (!tour) throw new Error(`Tour not found: ${title}`)
  return tour.id
}

const browser = await launch()

// ---------------------------------------------------------------- guest
if (section('T1', 'T2', 'T3', 'T4', 'A0')) {
  const context = await newContext(browser)
  const page = await context.newPage()

  await goto(page, '/')
  // Down to the first row of tour cards: the viewport alone cuts them in half.
  await shot(page, 'T1', { frame: 'full', maxHeight: 1500 })

  await goto(page, '/tours?region_id=' + (await regionId(page, 'North Lebanon')))
  await shot(page, 'T2')

  const byblos = await tourId(page, 'Byblos: 7,000 Years in a Day')
  await goto(page, `/tours/${byblos}`)
  await shot(page, 'T3', { frame: 'full', maxHeight: 1900 })
  await shot(page, 'T4', { frame: page.locator('section', { has: page.getByRole('heading', { name: 'Reviews' }) }).first(), maxHeight: 900 })

  await goto(page, '/register/operator')
  await shot(page, 'A0')

  await context.close()
}

async function regionId(page, name) {
  // This endpoint returns {categories, regions}, without a `data` wrapper.
  const { regions } = await api(page, '/reference-data')
  return regions.find((r) => r.name === name).id
}

// --------------------------------------------------------------- mobile
if (section('M1', 'M2', 'M3')) {
  const context = await newContext(browser, { mobile: true })
  const page = await context.newPage()
  await goto(page, '/')
  await shot(page, 'M1')
  const tour = await tourId(page, 'Cedars of God & Gibran Museum')
  await goto(page, `/tours/${tour}`)
  await shot(page, 'M2')
  await login(page, LAYLA)
  const food = await tourId(page, 'Beirut Food Trail: Gemmayzeh & Mar Mikhael')
  const departure = (await api(page, `/tours/${food}`)).data.upcoming_departures.find((d) => d.is_bookable && d.available_spots >= 2)
  await goto(page, `/tours/${food}/departures/${departure.id}/book`)
  await page.getByLabel('One traveler more').click()
  await shot(page, 'M3')
  await context.close()
}

// ------------------------------------------------------------- traveler
// Three blocks, each run only when one of its shots is wanted, because the
// first two change data: a re-run of T11 must not book again (the code
// AUTUMN10 works once per traveler).
if (section('T5', 'T6', 'T7', 'T8', 'T9', 'T10', 'T11', 'E2')) {
  const context = await newContext(browser)
  const page = await context.newPage()
  await login(page, LAYLA)

  if (section('T5', 'T6', 'T7', 'T8')) {
    // T5/T6: the checkout with a code applied, paid from the wallet.
    const tour = await tourId(page, 'Beiteddine Palace & Deir el Qamar')
    const departure = (await api(page, `/tours/${tour}`)).data.upcoming_departures.find((d) => d.is_bookable && d.available_spots >= 2)
    await goto(page, `/tours/${tour}/departures/${departure.id}/book`)
    await page.getByLabel('One traveler more').click()
    await page.getByLabel('Discount code').fill('AUTUMN10')
    await page.getByRole('button', { name: 'Apply' }).click()
    await page.getByText('Code AUTUMN10 applied').waitFor()
    // The quote refetches quietly (greyed, no spinner) after the spots and the
    // code change: wait until it really shows 2 travelers and the discount.
    await page.locator('aside').getByText(/× 2/).waitFor()
    await page.locator('aside').getByText(/Discount \(AUTUMN10/).waitFor()
    await page.waitForFunction(() => !document.querySelector('aside .opacity-60'))
    await settle(page)
    await shot(page, 'T5')
    // The <aside> is a full-height sticky column: crop its card only.
    await shot(page, 'T6', { frame: page.locator('aside > *').first() })

    if (section('T7', 'T8')) {
      // T7: book it for real; My bookings opens with the confirmation flash.
      await page.getByRole('button', { name: /^Confirm and pay/ }).click()
      await page.waitForURL('**/bookings')
      await shot(page, 'T7')

      // T8: the cancel dialog, closed again without cancelling.
      await page.getByRole('button', { name: 'Cancel booking' }).first().click()
      await shot(page, 'T8')
      await page.keyboard.press('Escape')
    }
  }

  if (section('T9')) {
    // T9: a review being written, with two photos (not sent).
    const food = await tourId(page, 'Beirut Food Trail: Gemmayzeh & Mar Mikhael')
    await goto(page, `/tours/${food}`)
    const form = page.locator('form', { has: page.getByLabel('Your review') })
    await form.locator('input[type="radio"][value="5"]').check({ force: true })
    await page.getByLabel('Your review').fill('Seven stops and seven stories. The mezze kitchen in Gemmayzeh was the highlight of our week in Beirut.')
    await form.locator('input[type="file"]').setInputFiles([`${PHOTOS}/beirut-courtyard.jpg`, `${PHOTOS}/beirut-corniche.jpg`])
    await shot(page, 'T9', { frame: form })
  }

  if (section('T10', 'T11', 'E2')) {
    // T10/T11: account page with a pending e-mail change (sends E2's first
    // mail). Requested only once: a re-run finds it already pending.
    await goto(page, '/account')
    if (!(await page.getByText('Waiting for confirmation').isVisible())) {
      await page.getByLabel('New e-mail address').fill('layla.h@example.test')
      await page.locator('form', { has: page.getByLabel('New e-mail address') }).getByLabel('Current password').fill(PASSWORD)
      await page.getByRole('button', { name: 'Send confirmation link' }).click()
      await page.getByText('Waiting for confirmation').waitFor()
    }
    await shot(page, 'T10', { frame: 'full', maxHeight: 2200 })
    // The wallet is a card (a div) headed "Wallet", not a <section>.
    const wallet = page.getByRole('heading', { name: 'Wallet', exact: true }).locator('xpath=ancestor::div[contains(@class, "p-5")][1]')
    await shot(page, 'T11', { frame: wallet })
  }

  await context.close()
}

// ------------------------------------------------------------- operator
if (section('O1')) {
  const context = await newContext(browser)
  const page = await context.newPage()
  await login(page, 'tarek@akkar-highlands.test')
  await goto(page, '/operator')
  await shot(page, 'O1')
  await context.close()
}
if (section('O2', 'O3', 'O4', 'O5', 'O6', 'O7')) {
  const context = await newContext(browser)
  const page = await context.newPage()
  await login(page, 'operator@lebanon-tourism.test')

  await goto(page, '/operator')
  await shot(page, 'O2')
  await goto(page, '/operator/tours')
  await shot(page, 'O3')

  const { data: tours } = await api(page, '/operator/tours')
  const qadisha = tours.find((t) => t.title === 'Qadisha Valley Monasteries Trek')
  await goto(page, `/operator/tours/${qadisha.id}/edit`)
  await shot(page, 'O4', { frame: 'full', maxHeight: 2400 })
  await shot(page, 'O5', { frame: page.locator('form', { has: page.getByLabel('Repeat weekly for') }) })

  // O7: a price above the $10,000 limit, refused by the API (nothing saved).
  await page.getByLabel('Price per person (USD)').fill('12500')
  await page.getByRole('button', { name: 'Save' }).first().click()
  await page.getByText('Please correct the highlighted fields.').waitFor()
  await shot(page, 'O7', { frame: page.getByLabel('Price per person (USD)').locator('xpath=ancestor::div[contains(@class,"space-y-1")][1]'), pad: 24 })

  await goto(page, '/operator/bookings')
  await shot(page, 'O6')
  await context.close()
}

// ---------------------------------------------------------------- admin
if (section('D1', 'D2', 'D3', 'D4', 'D5', 'D6', 'D7', 'D8', 'E2')) {
  const context = await newContext(browser)
  const page = await context.newPage()
  await login(page, 'admin@lebanon-tourism.test')

  await goto(page, '/admin')
  await page.getByRole('button', { name: 'Revenue' }).click()
  await shot(page, 'D1')

  await goto(page, '/admin/users')
  await page.getByRole('row', { name: /Ana Costa/ }).getByRole('button', { name: 'Add credit' }).click()
  await page.getByLabel('Amount (USD)').fill('25')
  await page.getByLabel('Reason').fill('Goodwill credit: late pickup in Batroun')
  await shot(page, 'D2', { route: '/admin/users' })
  await page.keyboard.press('Escape')

  await goto(page, '/admin/operators')
  await shot(page, 'D3')
  // Approve the demo's pending operator: sends the "operator approved" mail.
  await page.getByRole('row', { name: /Fadi Nassar/ }).getByRole('button', { name: 'Approve' }).click()
  await settle(page)

  for (const [id, path] of [['D4', '/admin/tours'], ['D5', '/admin/bookings'], ['D6', '/admin/discounts'], ['D7', '/admin/catalog'], ['D8', '/admin/audit']]) {
    await goto(page, path)
    await shot(page, id)
  }
  await context.close()
}

// ------------------------------------------------- flows that send e-mail
if (wanted('E1') || wanted('E2')) {
  const context = await newContext(browser)
  const page = await context.newPage()

  // Verify e-mail: a new traveler registers.
  await goto(page, '/register')
  await page.getByLabel('Full name').fill('Julia Weber')
  await page.getByLabel('E-mail').fill('julia.weber@example.test')
  await page.getByLabel('Password', { exact: true }).fill('a-long-showcase-password')
  await page.getByLabel(/Confirm/).fill('a-long-showcase-password')
  await page.locator('form button[type="submit"]').click()
  await page.waitForURL((url) => !url.pathname.startsWith('/register'))
  await page.context().clearCookies()

  // Reset password.
  await goto(page, '/forgot-password')
  await page.getByLabel('E-mail').fill(LAYLA)
  await page.locator('form button[type="submit"]').click()
  await page.getByText('Check your inbox').waitFor()

  // E-mail change, confirmed: the "your address changed" notice.
  await login(page, OMAR)
  await goto(page, '/account')
  await page.getByLabel('New e-mail address').fill('omar.k@example.test')
  await page.locator('form', { has: page.getByLabel('New e-mail address') }).getByLabel('Current password').fill(PASSWORD)
  await page.getByRole('button', { name: 'Send confirmation link' }).click()
  await page.getByText('Waiting for confirmation').waitFor()
  const confirmMail = await mail('omar.k@example.test', 'Confirm')
  const link = (await (await fetch(`${MAILPIT}/api/v1/message/${confirmMail.ID}`)).json()).HTML.match(/href="([^"]*confirm-email-change[^"]*)"/)[1].replaceAll('&amp;', '&')
  await page.goto(APP + new URL(link).pathname + new URL(link).search)
  // The page confirms by itself on load (a POST with the signed link).
  await page.getByRole('link', { name: /Go to my account|Log in/ }).waitFor()
  await settle(page)
  await context.close()

  // The mails, as Mailpit received them (only our showcase recipients).
  const mails = {
    'mail-verify': await mail('julia.weber@example.test', 'Verify'),
    'mail-reset': await mail(LAYLA, 'Reset'),
    'mail-booking': await mail(LAYLA, 'Booking'),
    'mail-approved': await mail('pending@lebanon-tourism.test', 'approved'),
    'mail-change-confirm': await mail('layla.h@example.test', 'Confirm'),
    'mail-changed': await mail(OMAR, 'changed'),
  }
  const viewer = await newContext(browser)
  const view = await viewer.newPage()
  await view.setViewportSize({ width: 720, height: 900 })
  for (const [id, message] of Object.entries(mails)) {
    await view.goto(`${MAILPIT}/view/${message.ID}.html`)
    await view.waitForLoadState('networkidle')
    const height = await view.evaluate(() => document.documentElement.scrollHeight)
    await view.screenshot({ path: `${OUT}${id}.png`, fullPage: true, clip: { x: 0, y: 0, width: 720, height: Math.min(height, 1100) } })
    manifest[id] = { subject: message.Subject, from: message.From.Name || message.From.Address, to: message.To[0].Address }
    console.log('mail', id, message.Subject)
  }
  await viewer.close()
}

/** Waits for the newest Mailpit message to `to` whose subject contains `subject`. */
async function mail(to, subject) {
  for (let attempt = 0; attempt < 60; attempt++) {
    const query = encodeURIComponent(`to:"${to}" subject:"${subject}"`)
    const { messages } = await (await fetch(`${MAILPIT}/api/v1/search?query=${query}`)).json()
    if (messages?.length) return messages[0]
    await new Promise((resolve) => setTimeout(resolve, 5000))
  }
  throw new Error(`No mail to ${to} about "${subject}" (is the queue worker running?)`)
}

await writeFile(OUT + 'manifest.json', JSON.stringify(manifest, null, 2))
await browser.close()
