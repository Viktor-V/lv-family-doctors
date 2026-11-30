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
