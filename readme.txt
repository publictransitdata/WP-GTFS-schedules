=== PTD GTFS Schedules ===
Contributors: icptd
Tags: public transport, timetable, schedules, gtfs, transit
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Public transport timetables from a GTFS feed: lists of lines, line pages with route diagrams, stop times and departure boards.

== Description ==

PTD GTFS Schedules turns the GTFS feed of a transport operator or authority into timetables on their WordPress site. Import the feed once, add a block to a page, and the timetables stay current as the feed is updated.

= What it shows =

* **Lines**: every line of the network, grouped by transport mode (trams, buses, night lines etc.), optionally in tabs. Each line links to its own page.
* **Line pages**: the directions of a line, a diagram of its route with the stops and the variants some trips take (detours, short workings, trips starting or ending elsewhere), and the timetable of the chosen stop. Departures that have left are greyed out and the next one is highlighted.
* **Stop timetables**: all departures from a stop on a given day, for every line or for one.
* **Stop search**: riders find their stop by name, also when they type "glowny" for "Główny". The stop's page shows its next departures and every line that calls there, each opening the line's timetable at that stop.
* **Departure boards**: the next departures from a stop, updating themselves while the page is open.
* **Trips**: every departure time opens its trip, from the first stop to the last, with the time at every stop. The rider's stop is highlighted, and the stops the trip has passed are greyed out.

= For riders =

* **The next departure at a glance**: departures that have left are greyed out and the next one is highlighted, and both move on as time passes.
* **No surprises about where a trip goes**: trips that end early or take another way are marked with a letter, explained under the timetable: "a – to City Stadium A".
* **Only the stops they can use**: stops where nobody can get on or off are left out, and riders see where to signal the driver (stops on request) and where they can only get on or only get off.
* **A clear picture of the route**: the diagram shows where branches leave the route, where they come back and where some trips end.
* **For everyone**: every icon and diagram has a text equivalent for screen readers, and the pages work without JavaScript.
* **Language support**: English, Ukrainian and Polish.

= For editors and admins =

* Blocks for the block editor and shortcodes for any page.
* Import from the feed's address or from an uploaded .zip file, then update it automatically every night or week.
* Imports run in short steps with progress shown, so large feeds work on shared hosting too. Visitors keep seeing the old schedule until the new one is fully imported.
* A stop finder in the admin gives ready-to-paste shortcodes.
* WP-CLI command for imports from the server.

= Shortcodes =

* `[ptd_gtfs_lines]`: the list of lines. Options: `modes="tram,bus"`, `layout="destinations"`, `tabs="yes"`, `night="mixed"`, `heading="3"`.
* `[ptd_gtfs_line]`: the line page. Put it, or the Line timetable block, on one page: every list of lines links there.
* `[ptd_gtfs_stop_search]`: the search field, for any page.
* `[ptd_gtfs_stop]`: the stop page. Put it, or the Stop block, on one page: every search leads there.
* `[ptd_gtfs_timetable stop="123"]`: the timetable of a stop; add `route="7"` for one line only.
* `[ptd_gtfs_departures stop="123" limit="8"]`: the next departures from a stop.

= Supported GTFS =

The plugin reads agency.txt, stops.txt, routes.txt, trips.txt, stop_times.txt, calendar.txt and calendar_dates.txt, including extended route types, times after midnight, arrival times where a vehicle waits at a stop, and stations with several platforms. Trips described only with frequencies.txt are not shown yet, and the times are the scheduled ones (no GTFS Realtime).

= Feedback =

Something does not work, or a feature is missing? Open an issue on [GitHub](https://github.com/publictransitdata/WP-GTFS-schedules/issues) or write to contact@publictransitdata.net.

== Installation ==

1. Install and activate the plugin.
2. Open **GTFS Schedules** in the admin menu. Enter the address of your GTFS feed, or upload its .zip file, and import it.
3. Add the **Lines** block to a page, for example the home page.
4. Create one page with the **Line timetable** block. Every Lines block on the site links to it.
5. Create one page with the **Stop** block, and add the **Stop search** block wherever riders should find it.
6. To show a single stop, look it up under **Find a stop** and paste its shortcode into any page.

== Frequently Asked Questions ==

= Where do I get a GTFS feed? =

Many transport authorities publish theirs as open data, you can export a GTFS feed from your scheduling system, or contact us: we can help your company or municipality create and maintain one.

= My feed is larger than the upload limit. =

Import it from its public address instead, or with WP-CLI on the server: `wp ptd-gtfs-schedules import --file=feed.zip`.

= How often is the timetable updated? =

As often as you choose in the settings: daily, weekly or manually. Automatic updates import from the feed's address at night through WP-Cron. On sites with little traffic, set up a real cron job for wp-cron.php, or run `wp ptd-gtfs-schedules import` from the server's cron. Automatic updates replace data imported from an uploaded file.

= Can I link lines to my own pages? =

Use the `ptd_gtfs_schedules_line_url`, `ptd_gtfs_schedules_stop_url` and `ptd_gtfs_schedules_trip_url` filters to give each line, stop and trip the address you want. The `ptd_gtfs_schedules_is_night_line` filter decides which lines count as night lines, and the `ptd_gtfs_schedules_imported` action runs after every import.

= How do I credit the data publisher? =

Many open data licences require it. Enter the credit under **Data source credit** in the settings, and it is shown under the timetables.

== External services ==

The plugin does not use any service of its own. It downloads the GTFS feed only from the address that the site's administrator enters in its settings, when an import runs: by hand, or automatically if automatic updates are switched on. Like other requests WordPress makes, this one carries the WordPress version and the address of the site. No data about visitors is sent.

Departure boards update themselves through the site's own REST API; nothing is requested from other sites.

== Screenshots ==

1. A line page: the route diagram with its variants and the timetable of the chosen stop.
2. The Lines block, grouped by transport mode.
3. A departure board.
4. The admin page: feed settings and import.

== Changelog ==

= 0.5.0 =
* New: riders find their stop by name with the Stop search block.
* New: the Stop block shows a stop's next departures and its lines, each opening the line's timetable at that stop.
* Fixed: pages could load slowly right after an import on some databases.
* Security: text from the feed or from a page's address can no longer run the site's shortcodes.
* Security: requests for arbitrary dates no longer fill the database with cached values.

= 0.4.0 =
* New: every departure time opens its trip, with the time at every stop.
* New: arrival times are imported, so a trip shows when the vehicle arrives and leaves where it waits at a stop.

= 0.3.2 =
* First public release.

== Upgrade Notice ==

= 0.5.0 =
To let riders search for stops, create a page with the Stop block and add the Stop search block where they should find it.

= 0.4.0 =
Arrival times appear after the next import of the feed.

== Credits ==

Icons from other projects, both under the MIT licence:

* The arrow: @icons by Valentin Fossati (https://github.com/Voxybuns/at-icons).
* The "on request" hand: Tabler Icons (https://tabler.io/icons).
