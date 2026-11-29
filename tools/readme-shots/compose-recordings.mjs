/*
 * Turns each recording (out/rec/<name>/: frames + frames.json) into an
 * animated WebP in docs/screenshots/<name>.webp.
 *
 *   node compose-recordings.mjs               all recordings in out/rec
 *   node compose-recordings.mjs flow-book     only these
 *
 * 1. Every frame is put in the same browser frame as the screenshots
 *    (brand gradient, window dots, the route in the address bar), by the
 *    same Chromium: no hand editing.
 * 2. ffmpeg joins the framed PNGs, each shown for its own duration, into
 *    an animated WebP that loops. GitHub plays animated WebP inline in a
 *    README; a video file in the repository would only be a link.
 */
import { execFileSync } from 'node:child_process'
import { mkdir, readdir, readFile, rm, stat, writeFile } from 'node:fs/promises'
import { launch } from './lib/browser.mjs'

const ROOT = new URL('./out/rec/', import.meta.url).pathname
const DEST = process.env.SHOTS_OUT ?? new URL('../../docs/screenshots/', import.meta.url).pathname
const FAVICON = new URL('../../frontend/public/favicon.svg', import.meta.url).pathname
const favicon = `data:image/svg+xml;base64,${(await readFile(FAVICON)).toString('base64')}`

const only = new Set(process.argv.slice(2))
const names = (await readdir(ROOT)).filter((name) => only.size === 0 || only.has(name))

// The browser frame of compose.mjs, smaller: 1280 px of app plus a margin.
const page = `<!doctype html><html><head><style>
  * { box-sizing: border-box; margin: 0; }
  body { width: 1360px; font-family: Inter, system-ui, sans-serif; }
  .canvas { padding: 36px 40px 44px; background: linear-gradient(135deg, #14532d 0%, #166534 38%, #0f5d63 68%, #0369a1 100%); }
  .browser { border-radius: 14px; overflow: hidden; background: #fff; box-shadow: 0 30px 60px -16px rgba(5, 30, 20, .55); }
  .bar { display: flex; align-items: center; gap: 18px; height: 44px; padding: 0 18px; background: #f5f5f4; border-bottom: 1px solid #e7e5e4; }
  .dots { display: flex; gap: 8px; } .dots span { width: 12px; height: 12px; border-radius: 50%; background: #d6d3d1; }
  .url { flex: 1; max-width: 560px; margin: 0 auto; height: 28px; display: flex; align-items: center; gap: 10px; padding: 0 14px;
         border-radius: 8px; background: #fff; border: 1px solid #e7e5e4; color: #57534e; font-size: 15px; }
  .url img { width: 15px; height: 15px; }
  #shot { display: block; width: 1280px; height: 800px; }
</style></head><body><div class="canvas"><div class="browser">
  <div class="bar"><div class="dots"><span></span><span></span><span></span></div>
    <div class="url"><img src="${favicon}" alt=""><span id="route"></span></div></div>
  <img id="shot" alt="">
</div></div></body></html>`

const browser = await launch()
const tab = await browser.newPage({ viewport: { width: 1360, height: 900 }, deviceScaleFactor: 1 })
await tab.setContent(page)
await mkdir(DEST, { recursive: true })
let total = 0

for (const name of names) {
  const dir = `${ROOT}${name}/`
  const frames = JSON.parse(await readFile(dir + 'frames.json', 'utf8'))
  const framed = `${dir}framed/`
  await rm(framed, { recursive: true, force: true })
  await mkdir(framed)

  let list = ''
  for (const frame of frames) {
    const data = `data:image/png;base64,${(await readFile(dir + frame.file)).toString('base64')}`
    await tab.evaluate(async ({ data, route }) => {
      document.getElementById('route').textContent = route
      const img = document.getElementById('shot')
      img.src = data
      await img.decode()
    }, { data, route: frame.route })
    await tab.locator('.canvas').screenshot({ path: framed + frame.file })
    list += `file '${frame.file}'\nduration ${(frame.ms / 1000).toFixed(3)}\n`
  }
  // The concat format ignores the last duration unless the file is repeated.
  list += `file '${frames.at(-1).file}'\n`
  await writeFile(framed + 'list.txt', list)

  const out = `${DEST}${name}.webp`
  execFileSync('ffmpeg', [
    '-y', '-loglevel', 'error',
    '-f', 'concat', '-safe', '0', '-i', framed + 'list.txt',
    '-fps_mode', 'vfr',
    '-c:v', 'libwebp_anim', '-lossless', '0', '-quality', '72', '-compression_level', '6',
    '-loop', '0',
    out,
  ])
  const { size } = await stat(out)
  total += size
  const seconds = frames.reduce((sum, f) => sum + f.ms, 0) / 1000
  console.log(`${name}.webp`.padEnd(28), `${frames.length} frames`, `${seconds.toFixed(1)} s`, `${Math.round(size / 1024)} KB`)
}

console.log('total'.padEnd(28), `${(total / 1024 / 1024).toFixed(2)} MB`)
await browser.close()
