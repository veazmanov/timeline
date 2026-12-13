# Timeline

Map timelines of a person's life, at **timeline.app.vjbe.net**. For each subject (Kepler first)
there are four kinds of entry:

| Type | Date | Other fields |
|---|---|---|
| **Location** | start and end | place, today's name, lat/lon, visit?, label side, note, source |
| **Letter** | one | sent/received, correspondent, summary, reference, link |
| **Publication** | one | title, short title, note, link |
| **Quote** (secondary literature) | one | quote, source (full), source (short, Chicago shortened), note |

Every date needs a year. Month and day are optional, and an entry is only as precise as the
source: `1613`, `Oct 1613` or `30 Oct 1613`. A year or month on its own covers the whole of it, so a
stay "until 1600" runs to the end of 1600.

There are no accounts, as in the feedback hat. "Start a timeline" gives it a private link,
`/t/` plus 10 characters from an alphabet without look-alikes (about 10^15 links). Anyone with the link
can view and edit it, and nothing lists the timelines publicly. Pages tell browsers not to pass the link
on as a referrer and ask search engines not to index them. Each browser remembers the timelines it has
opened (in localStorage) and lists them on the home page. On the server, `php artisan timeline:links`
lists every timeline with its link. The app sends no email.

## Pages

- `/` starts a timeline and lists the ones opened in this browser
- `/t/{code}` shows the map and timeline: drag the slider, use ← →, or click a mark on any of the
  four tracks. The ✕ shows where he was, and moves in a straight line between stays (dashed).
  The card shows the stay, then the letters, publications and quotes from that year. The URL
  keeps the date (`/t/{code}#1613.832`), so you can link to a moment. Each step zooms to the place
  and the home he came from; **Whole map** zooms back out.
- `/t/{code}/edit` is where you add and change things: everything in date order, filterable by type. Forms suggest
  sources, correspondents and places already in the timeline (a known place fills in its coordinates).
  The map card also has "Add in 1613" links, which come back to the map after saving.
- `/t/{code}/settings` has the name, dates, base map, the private link and deletion.

Where stays overlap, a visit wins, otherwise the stay that started most recently.

## Links and presenting

Each timeline has two links, both in Settings:

- **Edit link** `/t/{code}`: keep it to yourself. Present and Edit modes, everything editable.
- **View-only link** `/v/{view_code}`: share it, or open it for a talk. Present mode only; nothing on the page
  (not even photo addresses) reveals the edit link.

In Present mode ← → or a presentation clicker (PageDown / PageUp) steps through places and through the life
events, letters, publications and quotes ticked "in the presentation" (new letters start unticked; the
Entries page has a quick tick box). F, or the ⛶ button, goes fullscreen. Each entry can have a short public
**caption** for Present mode; notes and summaries stay private.

## Backups

`php artisan timeline:backup <dir>` writes `<dir>/YYYY-MM-DD/` with a consistent copy of the database
(SQLite `VACUUM INTO`, safe while the app is in use) and the uploaded photos, and keeps the last 14 days
(`--keep=N`). On the server, `crontab -e` and add:

```
17 3 * * * cd /var/www/timeline.app.vjbe.net && php artisan timeline:backup ~/backups/timeline >> ~/backups/timeline.log 2>&1
```

To restore: stop with `php artisan down`, copy a day's `database.sqlite` over `database/database.sqlite` and
its `images/` over `storage/app/private/images/`, then `php artisan up`.

## Local setup

```sh
composer run setup          # install, .env, key, sqlite, migrate
php artisan db:seed         # imports Kepler from database/data/kepler.yaml and prints his link
./dev.sh                    # http://localhost:8000
```

## Tests

```sh
composer test
```

## Importing YAML

The old map-timeline project files import directly. Optional `letters:`, `publications:` and
`quotes:` lists (each item with a `date:`) are read too:

```sh
php artisan timeline:import path/to/file.yaml --name="Johannes Kepler"   # prints the new private link
```

## Deploying

No node is needed: there is no Vite build, and Leaflet comes from cdnjs.

1. DNS: add an A record for `timeline.app` (or `*.app`) pointing at the server. The `*.vjbe.net`
   wildcard doesn't cover a name two levels down.
2. Caddy: add the block in `Caddyfile.example` (it uses your `laravel_app` snippet, like reps) to `~/dev/caddy-config`, then deploy it.
3. First time on the server:
   ```sh
   cd /var/www && git clone https://github.com/veazmanov/timeline.git timeline.app.vjbe.net
   cd timeline.app.vjbe.net && cp .env.example .env
   # in .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://timeline.app.vjbe.net,
   composer install --no-dev --optimize-autoloader && php artisan key:generate
   bash deploy.sh && sudo -u www-data php artisan db:seed --force
   ```
4. After that, deploy from your Mac with `./deploy.sh` (or `bin/deploy`): it runs the tests, pushes, then runs the
   server half over ssh (pull, then the freshly pulled script: install, migrate, cache) in maintenance mode.
   No sudo: your user is in the www-data group, like Ibid.

## The map

The default base map is drawn from files on this server, with no outside map service and no place names:

- `public/geo/*.json`: Natural Earth 1:10m land, lakes, rivers and modern borders, simplified by
  `bin/build-basemap` (committed to git).
- `public/tiles/relief/`: hill shading from Natural Earth's shaded-relief image, built by `bin/build-relief`
  (needs Python 3; fetches Pillow and numpy itself). Whole world to zoom 5, Europe and the Mediterranean to
  zoom 7. Not in git: run `bin/build-relief --upload` once to put the tiles on the server. Until they exist,
  the map simply has no relief.

The switch at the top right of the map turns place names, relief, rivers, lakes and borders on and off.

## Layout

- `app/Support/PartialDate.php` – year/month/day dates and their decimal-year span
- `app/Models/` – `Subject` with `Location`, `Letter`, `Publication`, `Quote` (all extend `Entry`)
- `app/Http/Controllers/EntryController.php` – one controller for all four types
- `public/js/timeline.js` – the map, slider and tracks; `public/css/app.css` – all styles
