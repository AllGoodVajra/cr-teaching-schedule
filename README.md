# Teaching Schedule

An Elementor widget for [chamtrul-rinpoche.com](https://chamtrul-rinpoche.com/).
It reads the teachings from the JetEngine **Schedule** content type (through a
Query Builder query) and shows them grouped by country and city. Each teaching
is an accordion row that opens to When, Where, Contact, Registration, Online,
Website and Notes. Empty fields are left out.

The design is built in, and every part can be changed in the Elementor
**Style** tab: fonts, sizes, colors, hover colors, borders, corners, shadows,
spacing and icons.

The plugin also contains the **Teaching Itinerary** widget (a country list that
jumps to each country in the schedule). On another page, such as the home page,
set **Schedule page** and it follows the schedule there: same countries, dates
and tours to be announced, each linked to its place. Saving a teaching refreshes
the cached pages (LiteSpeed).

## Installing the first time

Download `cr-teaching-schedule.zip` from the [latest release](../../releases/latest),
then in WordPress go to **Plugins → Add New → Upload Plugin**.

## Updates

From version 1.3.0 the plugin updates itself from this repository. You do not
need to upload a zip again.

1. Change the code, and raise the `Version:` line at the top of
   `cr-teaching-schedule.php` and `CR_TEACHING_SCHEDULE_VERSION` to the same
   number.
2. Push to `main`. The workflow in `.github/workflows/release.yml` builds the
   zip and publishes a release named after the version.
3. WordPress finds the new version within a few hours and shows it on the
   Plugins screen. Click **Update now**, or turn on **Enable auto-updates** for
   this plugin so it installs by itself. The **Check for updates** link under
   the plugin on the Plugins screen checks right away.

## Requirements

WordPress 6.0, PHP 7.4, Elementor 3.5 or newer, JetEngine with the Schedule
content type.

## Licence

GPL-2.0-or-later.
