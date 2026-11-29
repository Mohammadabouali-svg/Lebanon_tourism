/*
 * A "storyboard" screen recorder.
 *
 * Why not a real video recording: on a slow machine every API call takes
 * seconds, so a real-time recording would be mostly spinners, and it would
 * differ on every run. Instead the flow is driven step by step and a real
 * screenshot of the real app is taken at each moment worth seeing: while
 * the pointer moves to a button, while text is typed, after a page has
 * loaded. Each frame gets a display duration. Only the waiting is cut;
 * nothing on screen is drawn by us except the pointer.
 *
 * Output: out/rec/<name>/0001.png ... and frames.json (file, duration in
 * ms, route for the address bar). compose-recordings.mjs turns that into
 * an animated WebP.
 */
import { mkdir, writeFile } from 'node:fs/promises'
import { settle } from './browser.mjs'

const ROOT = new URL('../out/rec/', import.meta.url).pathname

// A plain arrow pointer, drawn by the page itself so it is in the screenshot.
const POINTER = `<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 28 28">
  <path d="M5 3 L5 22 L10 17 L14 25 L17 24 L13 16 L20 16 Z" fill="#1c1917" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg>`

export class Recorder {
  constructor(page, name) {
    this.page = page
    this.name = name
    this.dir = `${ROOT}${name}/`
    this.frames = []
    this.pointer = { x: 1000, y: 140 }
  }

  async start() {
    await mkdir(this.dir, { recursive: true })
  }

  /** Puts the pointer on the current page (pages replace the DOM on navigation). */
  async #drawPointer(pressed = false) {
    await this.page.evaluate(({ x, y, svg, pressed }) => {
      let el = document.getElementById('__readme_pointer')
      if (!el) {
        el = document.createElement('div')
        el.id = '__readme_pointer'
        el.innerHTML = svg
        Object.assign(el.style, { position: 'fixed', left: '0', top: '0', zIndex: '2147483647', pointerEvents: 'none' })
        document.body.append(el)
      }
      // A soft ring while "pressing", so a click is visible in a still frame.
      el.style.filter = pressed ? 'drop-shadow(0 0 0 rgba(0,0,0,0)) drop-shadow(0 0 6px rgba(22,163,74,.9))' : 'none'
      el.style.transform = `translate(${x - 5}px, ${y - 3}px)`
    }, { ...this.pointer, svg: POINTER, pressed })
  }

  /** One frame of the current screen, shown for `ms`. */
  async frame(ms, { pressed = false } = {}) {
    await this.#drawPointer(pressed)
    const file = `${String(this.frames.length + 1).padStart(4, '0')}.png`
    await this.page.screenshot({ path: this.dir + file })
    const url = new URL(this.page.url())
    this.frames.push({ file, ms, route: url.pathname + url.search })
  }

  /** Glides the pointer to the middle of an element (8 frames). */
  async moveTo(locator) {
    await locator.scrollIntoViewIfNeeded()
    const box = await locator.boundingBox()
    const from = { ...this.pointer }
    const to = { x: box.x + box.width / 2, y: box.y + box.height / 2 }
    for (let i = 1; i <= 8; i++) {
      const t = i / 8
      const ease = t < 0.5 ? 2 * t * t : 1 - (-2 * t + 2) ** 2 / 2
      this.pointer = { x: from.x + (to.x - from.x) * ease, y: from.y + (to.y - from.y) * ease }
      await this.frame(45)
    }
  }

  /** Moves to an element and clicks it; `then` waits for the app to answer. */
  async click(locator, { then, hold = 900 } = {}) {
    await this.moveTo(locator)
    await this.frame(220, { pressed: true })
    await locator.click()
    if (then) await then()
    await settle(this.page)
    await this.frame(hold)
  }

  /** Clicks into a field and types, a few characters per frame. */
  async type(locator, text, { hold = 500 } = {}) {
    await this.moveTo(locator)
    await locator.click()
    await locator.fill('')
    for (let i = 0; i < text.length; i += 2) {
      await locator.pressSequentially(text.slice(i, i + 2))
      await this.frame(90)
    }
    await this.frame(hold)
  }

  /** Scrolls the page smoothly to an element (6 frames). */
  async scrollTo(locator) {
    const target = await locator.evaluate((el) => el.getBoundingClientRect().top + window.scrollY - 120)
    const start = await this.page.evaluate(() => window.scrollY)
    for (let i = 1; i <= 6; i++) {
      await this.page.evaluate((y) => window.scrollTo(0, y), start + ((target - start) * i) / 6)
      await this.frame(60)
    }
  }

  async finish() {
    await writeFile(this.dir + 'frames.json', JSON.stringify(this.frames, null, 2))
    console.log('recorded', this.name, `${this.frames.length} frames`)
  }
}
