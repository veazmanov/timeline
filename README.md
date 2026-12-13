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

Anyone can view. Editing needs a passwordless sign-in: you enter your email and get a one-time
link. Only addresses in `TIMELINE_EDITORS` get a link. Opening the link shows a **Sign in**
button, so mail scanners that prefetch links can't use it up.

## Pages

- `/` lists the subjects
- `/kepler` shows the map and timeline: drag the slider, use ← →, or click a mark on any of the
  four tracks. The ✕ shows where he was, and moves in a straight line between stays (dashed).
  The card shows the stay, then the letters, publications and quotes from that year. The URL
  keeps the date (`/kepler#1613.832`), so you can link to a moment.
- `/kepler/list` shows everything in date order, filterable by type. When signed in it also
  has add and edit links.

Where stays overlap, a visit wins, otherwise the stay that started most recently.

## Local setup

```sh
composer run setup          # install, .env, key, sqlite, migrate
php artisan db:seed         # imports Kepler from database/data/kepler.yaml
./dev.sh                    # http://localhost:8000
```

Put your address in `TIMELINE_EDITORS` in `.env`. Locally `MAIL_MAILER=log`, so the sign-in
link appears in `storage/logs/laravel.log`.

## Tests

```sh
composer test
```

## Importing YAML

The old map-timeline project files import directly. Optional `letters:`, `publications:` and
`quotes:` lists (each item with a `date:`) are read too:

```sh
php artisan timeline:import path/to/file.yaml --slug=kepler --name="Johannes Kepler" [--replace]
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
   #          MAIL_* = your SMTP settings (as in reps), TIMELINE_EDITORS=victor@vjbe.net
   composer install --no-dev --optimize-autoloader && php artisan key:generate
   bash deploy.sh && sudo -u www-data php artisan db:seed --force
   ```
4. After that, deploy from your Mac with `bin/deploy`: it pushes, then runs `deploy.sh` on the server over `ssh -t`.

## Layout

- `app/Support/PartialDate.php` – year/month/day dates and their decimal-year span
- `app/Models/` – `Subject` with `Location`, `Letter`, `Publication`, `Quote` (all extend `Entry`)
- `app/Http/Controllers/EntryController.php` – one controller for all four types
- `public/js/timeline.js` – the map, slider and tracks; `public/css/app.css` – all styles
