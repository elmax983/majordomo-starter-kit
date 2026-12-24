# Roadmap

## Done

- Module page with package list, install, update and safe uninstall.
- State in `project_modules.DATA` (`installed`) with code hashes and versions.
- Package `basic_entities`: real simple devices of all `devices` module types
  (34 devices) and five demo Locations / `Rooms` objects, linked devices with
  configured properties and working class methods, plus `SK_EntitiesDemo`.
- Package `clock_chime`: `SK_Clock` / `StarterClock`, `onNewMinute/Hour/Day`.
- Package `sun_times`: `SK_Sun` / `StarterSun`, offline `date_sun_info()`.
- Package `modes`: `OperationalModes` Debug / Guests / Vacation,
  `StarterModes` hub, toggle scripts.
- Package `scenes`: seven visual scenes (home control + six scenario scenes)
  on an SVG floor plan with switches, informers, motion warning, modes and
  buttons calling real device methods.
- Package `scripts`: welcome, health check, presence simulation, two-slot
  schedule and report to a text file.
- Package `hints`: guide text file, `StarterHints`, `SK_ShowHints`, per-package
  “what it shows / how to adapt” notes on the module page.
- Package `panel`: first frontend tab (`layouts` + `cms/layouts/<ID>.html`) with
  live `%Object.Property|seconds%` cards for room, light, climate, sensors,
  scenes, modes, scripts and hints.
- Package `plans`: interactive SVG apartment plan with live state classes,
  clickable devices and dynamic `%Object.Property%` values.
- Package `patterns`: text/voice and conditional behaviour templates with action
  code.
- Package `menu`: configured control menu on the main page (status card,
  switches, brightness slider, thermostat plus/minus, scene buttons, mode
  switches, help actions).
- Installer support for assets, locations, simple devices, patterns, plans,
  commands and multi-state scene elements.
- `text_files` and class `template` support in the installer.
- `{{TOKEN}}` text substitution at install time (language-neutral packages).
- `requires` dependencies, dependency order and reverse-dependency protection.
- Package versioning: version display, update badge and additive updates.
- Bilingual docs (RU/EN), beginner guide and schematic UI mockups.
- Static package validator and installer smoke test.
- External reference check before uninstalling objects and scripts (scenes,
  layouts, scripts and methods keep the entity and are reported).
- Package reset action (safe uninstall + install) from the module page.

## Next

1. **Real screenshots and a short demo video** for the README.
2. **Evening / maintenance / nobody-home presets** on top of the demo devices.
3. **Automated integration test on a disposable MajorDoMo stand.**

## Later

- Other interface languages (module dictionaries only).
- Package signing / checksums for downloads.
- Import/export of package selections for fleets.
