# LV Family Doctors

A static, map-first directory of family doctors (*ģimenes ārsti*) in Latvia.
The official data is published as per-region Excel files; this project aims to
make it easier to search and explore on one interactive map with a list view.

## Data source

- Official NVD/VMNVD list:
  <https://www.vmnvd.gov.lv/lv/gimenes-arsti-atbilstosi-teritorijam>
- Five regional Excel files, updated by the source.
- The files are the source of truth; this project does not replace them.

## Goals

- Import the official Excel lists.
- Normalize doctors, practices, addresses, phones and opening hours.
- Geocode practice addresses with a cache and manual overrides.
- Show practices on one map and a searchable list.
- Filter by doctor, city and service territory.
- Build static HTML/JS and host it on GitHub Pages.
- Support LV, RU and EN.

## Disclaimer

This is an unofficial project and is not affiliated with NVD/VMNVD. The data
belongs to the original source. Always verify medical information with the
practice or the official service.

## Local development

```bash
docker compose up -d
```

PHP and Composer run inside the `php` container:

```bash
docker compose exec php php bin/console about
docker compose exec php composer install
```

The app is available at <http://localhost:8000>.

## Importing the official lists

```bash
docker compose exec php php bin/console app:import:download
docker compose exec php php bin/console app:import:parse
```

`app:import:download` discovers the current XLSX files on the VMNVD page and stages them under `var/import/`. `app:import:parse` imports the staged files, records warnings and activates the new import versions.

Useful options:

```bash
# only one region
docker compose exec php php bin/console app:import:download --region=riga

# use local XLSX files instead of downloading
docker compose exec php php bin/console app:import:download --source-dir=/path/to/files

# re-stage files that were already imported
docker compose exec php php bin/console app:import:download --force
```

Imported source files are not committed. `data/app.sqlite` is committed and contains the active import versions.

## Geocoding

```bash
docker compose exec php php bin/console app:geocode
```

Coordinates are resolved once and stored in `data/app.sqlite`; they are not requested at runtime or during the static build.

Useful options:

```bash
# calculate without saving
docker compose exec php php bin/console app:geocode --dry-run

# process only the first N pending addresses
docker compose exec php php bin/console app:geocode --limit=20

# re-geocode all addresses
docker compose exec php php bin/console app:geocode --force

# download fresh VZD source data
docker compose exec php php bin/console app:geocode --refresh
```

VZD source files are cached in `var/geocode/` and are not committed. Photon is used only for addresses that VZD cannot resolve precisely.

## Static build

```bash
docker compose exec php php bin/console tailwind:build --minify
docker compose exec php php bin/console asset-map:compile
docker compose exec php php bin/console app:build dist
```

For a GitHub Pages project site, pass the repository path as the base URL:

```bash
docker compose exec php php bin/console app:build dist --base-url=/lv-family-doctors
```

The build writes:

- localized map, list, about and `/doctors` pages;
- a static page for every practice under `/arsts/{id}`;
- `data/practices-list.json` and `data/practices-map.json`;
- `sitemap.xml` and `robots.txt`.
