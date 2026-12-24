# Timeline

Map timelines of a person's life, at **timeline.app.vjbe.net**. For each subject (Kepler first)
there are four kinds of entry:

| Type | Date | Other fields |
|---|---|---|
| **Location** | start and end | place, today's name, lat/lon, visit?, elsewhere?, label side, how much map to show, note, source |
| **Life event** | one (can be circa) | what happened, or for a **wedding** the two names and the place (shown as an invitation), note, caption, source |
| **Letter** | one | sent/received, correspondent, summary, reference, link |
| **Publication** | one | title, short title, note, link |
| **Quote** (secondary literature) | one | quote, source (full), source (short, Chicago shortened), note |

Every date needs a year. Month and day are optional, and an entry is only as precise as the
source: `1613`, `Oct 1613` or `30 Oct 1613`. A year or month on its own covers the whole of it, so a
stay "until 1600" runs to the end of 1600.

There are no accounts, as in the feedback hat. "Start a timeline" gives it a private link,
`/t/` plus 10 characters from an alphabet without look-alikes (about 10^15 links). Anyone with the link
can view and edit it, and Settings lets editors opt into a public home-page listing using only the view-only link. Pages tell browsers not to pass the link
on as a referrer and ask search engines not to index them. Each browser remembers the timelines it has
opened (in localStorage) and lists them on the home page. On the server, `php artisan timeline:links`
lists every timeline with its link. The app sends no email.

## Pages

- `/` starts a timeline and lists the ones opened in this browser
- `/t/{code}` is Present: the map fills the window above the timeline bar. ← → (or a clicker) steps through
  the presentation; it opens on the whole Holy Roman Empire, then the first place. A click on a mark on the tracks jumps there. Each step zooms to the place and the home he
  came from; **Whole map** zooms back out. The URL keeps the date (`#1613.832`) or the step (`#letters12`).
  On the edit link, **edit** (or E) opens what's on screen and saving comes back to it.
- `/t/{code}/map` is the Edit map: the same, with notes, sources, edit links, **+ Letter**, and, with
  "Secondary lit" switched on, every piece of it as a step (with its "in the presentation" switch, or L).
- `/t/{code}/edit` (Entries) is where you add and change things: everything in date order, filterable by type.
  Hover between two entries to add one there; drag ⠿ to order entries that share a date.
- `/t/{code}/references`, `/places`, `/people`: kept once, picked from lists in the forms.
- `/t/{code}/history`: every addition, edit (a book's parts, extracts and pictures included), deletion and removal, with Undo / Restore (kept six months).
- `/t/{code}/settings` has the name, dates, base map, the secondary-lit default, the links, downloads
  (everything, or just the secondary lit, as .txt), suggestions and deletion.

Where stays overlap, a visit wins, otherwise the stay that started most recently.

A place ticked **Elsewhere** is part of the story but not where the person was (Tycho Brahe sees a comet on Hven, 1577).
It is a step of its own, "Meanwhile at Hven", with no age; the person stays where they are, and a dotted line joins
the two. A life event can be ticked Elsewhere too; it has no position, so it only says "Meanwhile" and drops the age.
In a suggestions file: `"elsewhere": true`.

## Links and presenting

Each timeline has two links, both in Settings:

- **Edit link** `/t/{code}`: keep it to yourself. Present and Edit modes, everything editable.
- **View-only link** `/v/{view_code}`: share it, or open it for a talk. Present mode only; nothing on the page
  (not even photo addresses) reveals the edit link.

In Present mode ← → or a presentation clicker (PageDown / PageUp) steps through places and through the life
events, letters, publications and secondary lit ticked "in the presentation" (new letters start unticked; the
Entries page has a quick tick box). F, or the ⛶ button, goes fullscreen. Each entry can have a short public
**caption** for Present mode; notes and summaries stay private.

**Secondary lit** is a step only if it's switched on. Settings has the default; the "Secondary lit" switch in
the bar, in Edit and Present alike, changes that window only (for the tab). For a talk, run two windows: one with it, for you to
read from, and one without, on the projector.

## Backups

`php artisan timeline:backup <dir>` writes `<dir>/YYYY-MM-DD/` with a consistent copy of the database
(SQLite `VACUUM INTO`, safe while the app is in use) and the uploaded photos, and keeps the last 14 days
(`--keep=N`). On the server, `crontab -e` and add:

```
17 3 * * * cd /var/www/timeline.app.vjbe.net && php artisan timeline:backup ~/backups/timeline >> ~/backups/timeline.log 2>&1
```

`./deploy.sh` also makes one just before it migrates, in `~/backups/timeline/before-deploy/<date_time>/` (the last ten
are kept), and stops without migrating if that fails. All of these are on the server itself.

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
4. After that, deploy from your Mac with `bin/deploy`: it pushes, then runs `deploy.sh` on the server over `ssh -t`.

## The map

The default base map is drawn from files on this server, with no outside map service and no place names:

- `public/geo/*.json`: Natural Earth 1:10m land, lakes, rivers and modern borders, simplified by
  `bin/build-basemap` (committed to git).
- `public/tiles/relief/`: hill shading from Natural Earth's shaded-relief image, built by `bin/build-relief`
  (needs Python 3; fetches Pillow and numpy itself). Whole world to zoom 5, Europe and the Mediterranean to
  zoom 7. Not in git: run `bin/build-relief --upload` once to put the tiles on the server. Until they exist,
  the map simply has no relief.

- `public/geo/borders1600.json`: Europe's states around 1600, the Holy Roman and Ottoman Empires drawn firmly, built by
  `bin/build-borders-1600` from Historical Basemaps (A. Ourednik, GPL-3.0, world-scale precision). Corsica is
  moved from the Empire to Genoa and Crete from the Ottomans to Venice, where they belonged. The source gives the
  Ottomans all of Hungary; Royal Hungary (Habsburg) is cut out along an approximate line drawn by hand (see the script).
  Transylvania, Wallachia and Moldavia, Ottoman vassals, are inside the Ottoman outline.

The switch at the top right of the map turns place names, relief, rivers, lakes, the 1600 borders and modern
borders on and off.

## Layout

- `app/Support/PartialDate.php` – year/month/day dates and their decimal-year span
- `app/Models/` – `Subject` with `Location`, `LifeEvent`, `Letter`, `Publication`, `Quote` (all extend `Entry`);
  `Place`, `Person`, `Source` kept once per timeline; `Change` (History) recorded by the `Recorded` trait
- `app/Http/Controllers/EntryController.php` – one controller for all five types
- `public/js/timeline.js` – tracks, steps and map navigation. `basemap.js` sets up map layers and `overlays.js` renders the cards over the map. Styles in `public/css/` load in the order listed in the app layout.
