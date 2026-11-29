/*
 * Shared browser helpers for the screenshot scripts.
 *
 * Where this runs: inside the Playwright Docker image, attached to the
 * network namespace of the `frontend` container (`--network
 * container:...`). So "localhost:5173" here is the real Vite dev server,
 * exactly the origin Sanctum trusts (SANCTUM_STATEFUL_DOMAINS). Using any
 * other host name (http://frontend:5173, host.docker.internal) would make
 * the session cookie stateless and every login would fail with 401.
 *
 * Why everything waits so long: on a Windows checkout inside OneDrive each
 * API call takes several seconds (AGENTS.md §14). A short timeout would
 * capture spinners instead of pages.
 */
import { chromium } from 'playwright'

export const APP = process.env.APP_URL ?? 'http://localhost:5173'
export const MAILPIT = process.env.MAILPIT_URL ?? 'http://mailpit:8025'
export const PASSWORD = 'password'

export const DESKTOP = { width: 1440, height: 900 }
export const MOBILE = { width: 390, height: 844 }

/*
 * Makes screenshots repeatable: no animations or transitions (a shot taken
 * mid-fade differs every run), no blinking caret, no scrollbars (Linux
 * Chromium draws wide grey ones that no visitor on macOS/Windows sees).
 */
const STABILISE_CSS = `
  *, *::before, *::after { animation: none !important; transition: none !important; caret-color: transparent !important; }
  html { scrollbar-width: none; }
  ::-webkit-scrollbar { display: none; }
`

export async function launch() {
  return chromium.launch()
}

/** One context per role keeps the session cookies of the roles apart. */
export async function newContext(browser, { mobile = false, viewport, scale } = {}) {
  const context = await browser.newContext({
    viewport: viewport ?? (mobile ? MOBILE : DESKTOP),
    deviceScaleFactor: scale ?? (mobile ? 3 : 2),
    isMobile: mobile,
    hasTouch: mobile,
    locale: 'en-US',
    timezoneId: 'Asia/Beirut',
    reducedMotion: 'reduce',
  })
  context.setDefaultTimeout(90_000)
  context.setDefaultNavigationTimeout(90_000)
  await context.addInitScript((css) => {
    document.addEventListener('DOMContentLoaded', () => {
      const style = document.createElement('style')
      style.textContent = css
      document.head.append(style)
    })
  }, STABILISE_CSS)
  return context
}

/*
 * "Settled" = no request in flight, no spinner, every <img> decoded.
 * networkidle alone is not enough: React Query starts some requests only
 * after the first ones answered.
 */
export async function settle(page) {
  await page.waitForLoadState('networkidle')
  // Right after a client-side navigation the new page may not have started
  // its requests yet: "idle" for a moment, then a spinner. Give it time to.
  await page.waitForTimeout(500)
  // The app's <Spinner> is the only element with .animate-spin. (Not
  // [role="status"]: polite <Alert>s use that role too.)
  await page.waitForFunction(() => !document.querySelector('.animate-spin'), null, { timeout: 120_000 })
  await page.waitForLoadState('networkidle')
  // page.evaluate has no timeout of its own: cap it, so one image that
  // never decodes cannot hang the whole run.
  await page.evaluate(async () => {
    const ready = Promise.all([
      ...[...document.images].map((img) => (img.complete ? null : img.decode().catch(() => null))),
      document.fonts.ready,
    ])
    await Promise.race([ready, new Promise((resolve) => setTimeout(resolve, 30_000))])
  })
}

/** Progress lines, so a slow or stuck step shows where it is. */
export function step(message) {
  console.log(new Date().toISOString().slice(11, 19), message)
}

export async function goto(page, path) {
  step(`open ${path}`)
  await page.goto(APP + path)
  await settle(page)
}

/** Logs in through the real login form (Sanctum session cookie, CSRF). */
export async function login(page, email) {
  step(`log in as ${email}`)
  await page.goto(APP + '/login')
  await page.getByLabel('E-mail').fill(email)
  await page.getByLabel('Password').fill(PASSWORD)
  await page.getByRole('button', { name: 'Log in' }).click()
  await page.waitForURL((url) => !url.pathname.startsWith('/login'), { timeout: 120_000 })
  await settle(page)
}
