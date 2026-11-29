# Screenshots

The images in this folder are shown in the project's [README](../../README.md).
They are **generated**, not edited by hand: after a UI change, run one
command to rebuild them all. Why it works this way is in
[docs/decisions.md](../decisions.md) (D27).

## Regenerating the screenshots

With the stack running (`make up`):

```bash
make screenshots
```

It takes 20 to 40 minutes on a Windows checkout inside OneDrive (every API
call is slow there, see [docs/01-getting-started.md](../01-getting-started.md)),
a few minutes elsewhere. Step by step:

| Step | What happens | Where |
|---|---|---|
| 1. `make showcase` | Drops and re-creates the throwaway database `lebanon_tourism_showcase`, points `php` and `queue` at it, and seeds Catalog + Demo + `ShowcaseSeeder` | `tools/readme-shots/showcase.sh`, `backend/database/seeders/ShowcaseSeeder.php` |
| 2. Capture | A headless Chromium logs in as each role through the real login form and takes the raw shots, including the e-mails in Mailpit | `tools/readme-shots/capture.mjs` → `tools/readme-shots/out/raw/` |
| 3. Compose | Each raw shot is placed in the same template (brand gradient, browser or phone frame, title) and saved as WebP | `tools/readme-shots/compose.mjs`, `shots.mjs` → `docs/screenshots/*.webp` |
| 4. Record | The four flows of "See it in action" are played step by step (see below) | `tools/readme-shots/record.mjs`, `lib/recorder.mjs` → `out/rec/<flow>/` |
| 5. Compose the recordings | Every frame gets the browser frame; ffmpeg joins them into a looping animated WebP | `tools/readme-shots/compose-recordings.mjs` → `docs/screenshots/flow-*.webp` |
| 6. `make showcase-off` | `php` and `queue` go back to your own database | |

Only the recordings: `make recordings`.

## How the recordings are made

They are not videos of the screen in real time: on a slow machine every
request takes seconds, so a real recording would be mostly spinners and
would differ on every run. Instead the script drives each flow and takes a
real screenshot of the real app at every moment worth seeing (the pointer
moving to a button, text being typed, a page that has loaded), each with its
own display time. Only the waiting is cut; the pointer is the only thing
drawn on top of the app.

They are **animated WebP**, not MP4: GitHub plays animated images inline in a
README, while a video file committed to the repository only shows as a link.
They are silent, since a README cannot play sound.

**Your own data is never touched:** the showcase lives in its own database,
and its uploaded photos are deleted again by the next `make showcase`. While
the showcase is on, http://localhost:5173 shows the showcase data; `make
showcase-off` switches back.

No `make` (Windows without WSL)? Run `sh tools/readme-shots/showcase.sh`, then
the `docker build` and `docker run` lines of the `screenshots` target in the
[Makefile](../../Makefile), then `docker compose up -d php queue` and
`docker compose restart nginx`.

### Only some images

```bash
make showcase
docker build -t lebanon-tourism-shots tools/readme-shots
docker run --rm --network container:$(docker compose ps -q frontend) -v "$PWD:/repo" \
  -w /repo/tools/readme-shots -e PHOTOS_DIR=/repo/backend/database/seeders/showcase/images \
  lebanon-tourism-shots sh -c "npm ci && node capture.mjs T5 T6 && node compose.mjs traveler-checkout traveler-quote"
make showcase-off
```

Shot ids (`T5`) and file names (`traveler-checkout`) are listed in
`tools/readme-shots/shots.mjs`.

## Looking around the showcase yourself

After `make showcase`, every account's password is `password`:

| Account | What you see |
|---|---|
| `layla.haddad@example.test` | The traveler in the screenshots: a year of trips, a refund, reviews |
| `operator@lebanon-tourism.test` | Cedars Trails, with a year of bookings on the dashboard |
| `tarek@akkar-highlands.test` | An operator waiting for approval |
| `admin@lebanon-tourism.test` | The administrator, with a full audit log |

The demo accounts of the main README work too.

## Fonts

The app uses the visitor's system font (`system-ui`). The capture image is
Linux, where that would be a plain fallback font, and the fonts of macOS
and Windows may not be redistributed. The screenshots therefore use
[Inter](https://rsms.me/inter/) (SIL Open Font License), installed in
`tools/readme-shots/Dockerfile`. On your machine the app looks the same,
in your system's own font.

## Credits

The tour and review photos are from Wikimedia Commons, under the licences
listed in
[backend/database/seeders/showcase/images/CREDITS.md](../../backend/database/seeders/showcase/images/CREDITS.md).
The screenshots that show them carry the same licences for those photos.
