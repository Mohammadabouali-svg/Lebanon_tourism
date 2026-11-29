/*
 * Survey: one raw, full-page screenshot of every route, as every role.
 *
 * Not used for the README itself. It answers "does every page still work,
 * and what does it look like with the current data?" before anyone writes
 * a shot list or re-shoots after a UI change. Writes to out/survey/.
 *
 *   node survey.mjs
 */
import { mkdir } from 'node:fs/promises'
import { goto, launch, login, newContext } from './lib/browser.mjs'

const OUT = new URL('./out/survey/', import.meta.url).pathname

const plan = {
  guest: { email: null, paths: ['/', '/tours', '/tours/1', '/about', '/login', '/register', '/register/operator', '/forgot-password', '/does-not-exist'] },
  traveler: { email: 'traveler@lebanon-tourism.test', paths: ['/bookings', '/account', '/tours/1/departures/1/book'] },
  pending: { email: 'pending@lebanon-tourism.test', paths: ['/operator'] },
  operator: { email: 'operator@lebanon-tourism.test', paths: ['/operator', '/operator/tours', '/operator/tours/new', '/operator/bookings'] },
  admin: {
    email: 'admin@lebanon-tourism.test',
    paths: ['/admin', '/admin/users', '/admin/operators', '/admin/tours', '/admin/bookings', '/admin/discounts', '/admin/catalog', '/admin/audit'],
  },
}

await mkdir(OUT, { recursive: true })
const browser = await launch()

for (const [role, { email, paths }] of Object.entries(plan)) {
  const context = await newContext(browser)
  const page = await context.newPage()
  if (email) await login(page, email)

  for (const path of paths) {
    const name = `${role}${path.replaceAll('/', '_') || '_home'}`
    try {
      await goto(page, path)
      await page.screenshot({ path: `${OUT}${name}.png`, fullPage: true })
      console.log('ok  ', name)
    } catch (error) {
      console.log('FAIL', name, error.message.split('\n')[0])
    }
  }
  await context.close()
}

await browser.close()
