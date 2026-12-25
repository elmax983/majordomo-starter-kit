# Changelog

All notable changes to MajorDoMo Starter Kit.

## 1.0.0 — 2026-12-25

First public release. Includes all features and fixes developed during the
0.1.x cycle and verified on a MajorDoMo alpha stand.

### Module

- Package list with install, update and safe uninstall.
- Dependency handling: `requires`, install order, reverse uninstall order and
  reverse-dependency protection.
- Package versions with installed/available display and additive updates.
- `{{TOKEN}}` localization at install time.
- Class display templates, text files, scenes and frontend layouts.
- Module-local dictionaries (`lang/default.php`, `lang/ru.php`).
- Static package validator and installer smoke test.
- Bilingual READMEs and a beginner guide with Russian and English UI mockups.
- **Reset selected** action: safe uninstall followed by a fresh install of the
  selected packages that were actually removed.
- External reference check before uninstalling objects and scripts: references
  from scenes, layouts, scripts and methods keep the entity and are reported.
- Module-local descriptions for the `clock_chime` and `sun_times` packages.
- Packages UI no longer shows version numbers (internal versions still drive
  additive updates).
- Module title is stored translated in `project_modules` (no raw
  `<#LANG_...>` placeholder in the admin menu or page header).
- **Devices and rooms**: real `locations` (Rooms class) and simple devices of
  every `devices` module type with configured properties and working class
  methods; each device is linked to a room.
- **Scenes**: seven visual scenes on an SVG floor plan (home control + six
  scenario scenes) with switches, informers, motion warning, modes, buttons and
  live values.
- **Apartment plan**: interactive SVG plan with live states, clickable devices
  and dynamic values.
- **Behaviour templates**: message and conditional patterns with action code.
- **Control menu**: configured commands on the main page (status card, lamp
  switch, brightness slider, relay switch, thermostat target, scene buttons,
  mode switches, help actions).
- Installer support for assets, locations, devices, patterns, plans, commands
  and multi-state scene elements; safe uninstall and update for all of them.
- Market archive build script `tools/build_market_archive.sh` (clean
  `starter_kit.tar.gz` with `starter_kit/modules/starter_kit` and
  `starter_kit/templates/starter_kit`).
- Uninstalling a package with renamed/edited entities now keeps those entities
  as user entities and still clears the package from the installed state, so
  other packages can be removed and the kept entity is not lost.

### Bug fixes

- PHP 8 warnings from missing `SQLSelectOne()` rows no longer appear during
  conflict checks and uninstall/update.
- Uninstalling a package removes child classes before parent classes (previously
  a parent class such as `SK_Device` could remain after `basic_entities`).
- `{{TOKEN}}` placeholders are now resolved in class, object and script titles,
  not only in scenes and layouts.
- Managed text/layout paths are validated against traversal, and object method
  upgrades no longer create duplicates.
- Safe uninstall detects edited onchange hooks, changed object classes and
  edited object method code.
- Sun times are calculated for local noon, so the date stays correct in any
  time zone.
- Installer smoke test runs with `E_ALL` and simulates MajorDoMo's `null` result
  for missing rows.

### Packages

| Package | Version | Contents |
|---|---|---|
| `basic_entities` | 3 | 34 simple devices of all types + 5 Locations/Rooms, `SK_EntitiesDemo` |
| `clock_chime` | 1 | `SK_Clock`, quiet hours, chime counter, `onNewMinute/Hour/Day` |
| `sun_times` | 1 | `SK_Sun`, offline sunrise/sunset/twilight, `SK_SunTimes` |
| `modes` | 2 | `OperationalModes` Debug / Guests / Vacation, `StarterModes`, toggle scripts |
| `scenes` | 3 | Home control scene + six scenario scenes on SVG floor plan |
| `scripts` | 3 | Welcome, health check, presence simulation, schedule, report |
| `hints` | 2 | Beginner guide text file, `StarterHints`, `SK_ShowHints` |
| `panel` | 3 | First frontend tab with live room, light, climate, sensors, scenes, modes, scripts and hints |
| `plans` | 1 | Interactive SVG apartment plan with live states |
| `patterns` | 1 | Message and conditional behaviour templates |
| `menu` | 1 | Control menu on the main page |

### Scenes 2

- Added Movie night and Guests.
- Guests activates the Guest mode.
- Requires `modes`.

### Scripts 2

- Added `SK_Report` writing `cms/texts/starter_kit_report.txt`.
- Requires `modes`.

### Panel 2

- Added modes and hints cards.
- Requires `modes` and `hints`.

## 0.1.0 — 2026-11-21

- Skeleton module, `clock_chime` and `sun_times` packages.
- Install/uninstall safety with code hashes.
