/*
 * Compose: turns the raw captures (out/raw) into the README images
 * (docs/screenshots/*.webp), all from one HTML/CSS template, rendered by
 * the same Chromium. No hand editing, so every image can be rebuilt.
 *
 *   node compose.mjs                 every image in shots.mjs
 *   node compose.mjs traveler-home   only these files
 *
 * Colours are the app's own tokens (frontend/src/index.css): cedar green
 * brand-* and Mediterranean blue sea-*, stone neutrals. WebP is encoded by
 * Chromium's canvas (toDataURL), so no image library is needed.
 */
import { mkdir, readFile, stat, writeFile } from 'node:fs/promises'
import { launch } from './lib/browser.mjs'
import { shots } from './shots.mjs'

const RAW = new URL('./out/raw/', import.meta.url).pathname
const DEST = process.env.SHOTS_OUT ?? new URL('../../docs/screenshots/', import.meta.url).pathname
const FAVICON = new URL('../../frontend/public/favicon.svg', import.meta.url).pathname
const WIDTH = 2400
const QUALITY = 0.86

const only = new Set(process.argv.slice(2))
const manifest = JSON.parse(await readFile(RAW + 'manifest.json', 'utf8'))
const favicon = `data:image/svg+xml;base64,${(await readFile(FAVICON)).toString('base64')}`

/** Raw PNGs are embedded as data URLs: the page needs no file access. */
async function raw(id) {
  return `data:image/png;base64,${(await readFile(`${RAW}${id}.png`)).toString('base64')}`
}

const ROLE_COLOURS = {
  Guest: '#0369a1', // sea-700
  Traveler: '#0284c7', // sea-600
  Operator: '#15803d', // brand-700
  Admin: '#292524', // stone-800
  'E-mail': '#57534e', // stone-600
}

const css = `
  * { box-sizing: border-box; margin: 0; }
  body { width: ${WIDTH}px; font-family: Inter, system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
  .canvas {
    position: relative; overflow: hidden; padding: 112px 120px 128px;
    background: linear-gradient(135deg, #14532d 0%, #166534 38%, #0f5d63 68%, #0369a1 100%);
  }
  /* A faint dot grid, so large areas of gradient do not look empty. */
  .canvas::before {
    content: ''; position: absolute; inset: 0; opacity: .10;
    background-image: radial-gradient(#fff 1.4px, transparent 1.6px); background-size: 28px 28px;
    mask-image: linear-gradient(160deg, #000 0%, transparent 55%);
  }
  .text { position: relative; display: flex; flex-direction: column; align-items: flex-start; gap: 22px; margin-bottom: 72px; max-width: 1900px; }
  .pill { display: inline-flex; align-items: center; gap: 12px; padding: 10px 24px 10px 18px; border-radius: 999px;
          background: #fff; font-size: 26px; font-weight: 600; letter-spacing: .02em; }
  .pill i { width: 14px; height: 14px; border-radius: 50%; }
  h1 { color: #fff; font-size: 76px; font-weight: 700; letter-spacing: -.02em; line-height: 1.05; }
  p.sub { color: rgba(255,255,255,.84); font-size: 36px; line-height: 1.35; }

  .browser { position: relative; margin: 0 auto; border-radius: 22px; overflow: hidden; background: #fff;
             box-shadow: 0 50px 100px -20px rgba(5, 30, 20, .55), 0 0 0 1px rgba(255,255,255,.12); }
  .bar { display: flex; align-items: center; gap: 28px; height: 68px; padding: 0 28px; background: #f5f5f4; border-bottom: 1px solid #e7e5e4; }
  .dots { display: flex; gap: 12px; } .dots span { width: 18px; height: 18px; border-radius: 50%; background: #d6d3d1; }
  .url { flex: 1; max-width: 900px; margin: 0 auto; height: 42px; display: flex; align-items: center; gap: 14px; padding: 0 22px;
         border-radius: 12px; background: #fff; border: 1px solid #e7e5e4; color: #57534e; font-size: 23px; }
  .url img { width: 22px; height: 22px; }
  .browser > img.shot { display: block; width: 100%; }

  .detail { position: relative; margin: 0 auto; width: fit-content; max-width: 2160px; padding: 36px; border-radius: 28px; background: #fff;
            box-shadow: 0 50px 100px -20px rgba(5, 30, 20, .55), 0 0 0 6px rgba(34, 197, 94, .55); }
  .detail img { display: block; border-radius: 10px; }

  .phones { position: relative; display: flex; justify-content: center; gap: 96px; }
  .phone { width: 560px; padding: 22px; border-radius: 76px; background: #1c1917;
           box-shadow: 0 50px 100px -20px rgba(5, 30, 20, .6), inset 0 0 0 3px #44403c; }
  .phone img { display: block; width: 100%; border-radius: 56px; }

  .mails { position: relative; display: flex; justify-content: center; align-items: flex-start; gap: 56px; }
  .mail { width: 690px; border-radius: 22px; overflow: hidden; background: #fff; box-shadow: 0 40px 80px -20px rgba(5, 30, 20, .55); }
  .mail header { padding: 26px 30px 22px; background: #f5f5f4; border-bottom: 1px solid #e7e5e4; font-size: 21px; color: #57534e; line-height: 1.5; }
  .mail header b { display: block; margin-bottom: 6px; color: #1c1917; font-size: 26px; font-weight: 600; }
  .mail img { display: block; width: 100%; }

  /* Hero banner */
  .hero { display: grid; grid-template-columns: 860px 1fr; align-items: center; gap: 40px; height: 1100px; padding: 0 0 0 120px; overflow: hidden; }
  .brand { display: flex; align-items: center; gap: 26px; color: #fff; font-size: 54px; font-weight: 700; letter-spacing: -.01em; }
  .brand img { width: 96px; height: 96px; border-radius: 22px; }
  .hero h1 { margin-top: 48px; font-size: 88px; }
  .hero p.sub { margin-top: 30px; font-size: 38px; }
  .stack { margin-top: 44px; display: flex; flex-wrap: wrap; gap: 14px; }
  .stack span { padding: 10px 20px; border-radius: 999px; background: rgba(255,255,255,.14); color: #fff; font-size: 24px; font-weight: 500; }
  .collage { position: relative; height: 100%; }
  /* The collage column is 1380 px wide (2400 - 120 - 860 - 40): everything fits inside it. */
  .collage .browser { position: absolute; margin: 0; }
  .collage .back { top: 130px; left: 230px; }
  .collage .front { top: 330px; left: 0; }
  .collage .phone { position: absolute; top: 210px; left: 1010px; width: 340px; padding: 14px; border-radius: 52px; }
  .collage .phone img { border-radius: 42px; }
`

function pill(role) {
  return `<span class="pill" style="color:${ROLE_COLOURS[role]}"><i style="background:${ROLE_COLOURS[role]}"></i>${role}</span>`
}

const text = (shot) => `<div class="text">${pill(shot.role)}<h1>${shot.title}</h1><p class="sub">${shot.subtitle}</p></div>`

const browserFrame = async (id, width, cls = '') => `
  <div class="browser ${cls}" style="width:${width}px">
    <div class="bar"><div class="dots"><span></span><span></span><span></span></div>
      <div class="url"><img src="${favicon}" alt="">${manifest[id]?.route ?? '/'}</div></div>
    <img class="shot" src="${await raw(id)}" alt="">
  </div>`

async function render(shot) {
  switch (shot.layout) {
    case 'browser':
      return `<div class="canvas">${text(shot)}${await browserFrame(shot.raw, 2160)}</div>`
    case 'detail': {
      // Shown at the size it was captured (2x), capped to the canvas.
      const size = await imageSize(`${RAW}${shot.raw}.png`)
      const width = Math.min(size.width, 2088)
      return `<div class="canvas">${text(shot)}<div class="detail"><img src="${await raw(shot.raw)}" style="width:${width}px" alt=""></div></div>`
    }
    case 'phones': {
      const phones = await Promise.all(shot.raws.map(async (id) => `<div class="phone"><img src="${await raw(id)}" alt=""></div>`))
      return `<div class="canvas">${text(shot)}<div class="phones">${phones.join('')}</div></div>`
    }
    case 'mails': {
      const mails = await Promise.all(shot.raws.map(async (id) => {
        const m = manifest[id]
        return `<div class="mail"><header><b>${escape(m.subject)}</b>From: ${escape(m.from)}<br>To: ${escape(m.to)}</header><img src="${await raw(id)}" alt=""></div>`
      }))
      return `<div class="canvas">${text(shot)}<div class="mails">${mails.join('')}</div></div>`
    }
    case 'hero': {
      const [front, back, phone] = shot.raws
      return `<div class="canvas" style="padding:0"><div class="hero">
        <div>
          <div class="brand"><img src="${favicon}" alt="">Lebanon Tourism</div>
          <h1>Guided tours across Lebanon, booked safely.</h1>
          <p class="sub">Travelers book, operators publish, administrators run the platform. A teaching codebase built to be read.</p>
          <div class="stack"><span>Laravel 13</span><span>PostgreSQL 18</span><span>React 19</span><span>TypeScript</span><span>Tailwind CSS 4</span><span>Docker</span></div>
        </div>
        <div class="collage">
          ${await browserFrame(back, 1000, 'back')}
          ${await browserFrame(front, 1000, 'front')}
          <div class="phone"><img src="${await raw(phone)}" alt=""></div>
        </div>
      </div></div>`
    }
  }
  throw new Error(`Unknown layout ${shot.layout}`)
}

const escape = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c])

/** PNG width/height from the IHDR chunk (bytes 16..24). */
async function imageSize(path) {
  const header = (await readFile(path)).subarray(16, 24)
  // Raw shots are taken at deviceScaleFactor 2; show them at 1:1 CSS pixels x2 = native.
  return { width: header.readUInt32BE(0), height: header.readUInt32BE(4) }
}

await mkdir(DEST, { recursive: true })
const browser = await launch()
const page = await browser.newPage({ viewport: { width: WIDTH, height: 1000 }, deviceScaleFactor: 1 })
let total = 0

for (const shot of shots) {
  if (only.size && !only.has(shot.file)) continue
  await page.setContent(`<!doctype html><html><head><style>${css}</style></head><body>${await render(shot)}</body></html>`)
  await page.evaluate(() => Promise.all([...document.images].map((img) => img.decode())))
  const png = await page.locator('.canvas').screenshot({ type: 'png' })

  // PNG → WebP inside Chromium.
  const webp = await page.evaluate(async ({ data, quality }) => {
    const bitmap = await createImageBitmap(await (await fetch(data)).blob())
    const canvas = Object.assign(document.createElement('canvas'), { width: bitmap.width, height: bitmap.height })
    canvas.getContext('2d').drawImage(bitmap, 0, 0)
    return canvas.toDataURL('image/webp', quality).split(',')[1]
  }, { data: `data:image/png;base64,${png.toString('base64')}`, quality: QUALITY })

  const file = `${DEST}${shot.file}.webp`
  await writeFile(file, Buffer.from(webp, 'base64'))
  const { size } = await stat(file)
  total += size
  console.log(`${shot.file}.webp`.padEnd(32), `${Math.round(size / 1024)} KB`)
}

console.log('total'.padEnd(32), `${(total / 1024 / 1024).toFixed(2)} MB`)
await browser.close()
