# MajorDoMo Starter Kit

[Русский](README.md) | **English**

**Module version: 0.1.2 (in development).**

Optional MajorDoMo module that installs ready-made example packages into a fresh
system: classes, objects, properties, methods, scripts, scenes, working modes,
frontend pages and text files.

![Starter Kit overview](docs/images/overview.svg)

## Why

A fresh MajorDoMo installation is empty, and a beginner does not know where to
start. The core has useful features that are not shown anywhere: `onNewMinute`,
`onNewHour`, `onNewDay`, day parts, sunrise/sunset, twilight, `OperationalModes`
and property `onchange` hooks. Starter Kit demonstrates them together and gives
examples you can adapt.

Beginner guide: [`docs/GUIDE.en.md`](docs/GUIDE.en.md)
([Russian](docs/GUIDE.ru.md)).

## Principles

- No core changes and no database schema changes.
- Only regular MajorDoMo entities: classes, properties, objects, methods,
  scripts, scenes, layouts and text files.
- Nothing is installed automatically: an administrator selects packages on the
  module page.
- Only entities created by this module and left unchanged are removed.
- No MQTT, Telegram, external APIs or real hardware: examples work offline.
- Module localization lives in `modules/starter_kit/lang/`; core dictionaries are
  not modified.

## Installation

```sh
# from the repository root
sudo ./install.sh /var/www
```

Or manually:

1. Copy `modules/starter_kit` to `<MajorDoMo>/modules/`.
2. Copy `templates/starter_kit` to `<MajorDoMo>/templates/`.
3. Set the owner to `www-data:www-data` (Linux).
4. Open **Control panel → Modules → Starter Kit**.
5. Select packages and press **Install selected**.

Dependencies are installed in the right order automatically. MajorDoMo does not
need a restart, but `Timer` subclass objects start receiving `onNewMinute` /
`onNewDay` after `cycle_main` restarts.

### Screenshots and mockups

| Module page | Frontend panel |
|---|---|
| ![Module page](docs/images/module-page.svg) | ![Panel](docs/images/panel.svg) |

These are schematic UI mockups, not screenshots of a specific installation: the
package list and values depend on your system.

## Packages

- **Devices and rooms** — real simple devices of every `devices` module type
  (relay, dimmer, RGB, thermostat, climate, TV, media, vacuum, group, motion,
  temperature/humidity/CO2/pressure/power/light/leak/smoke sensors, door/window,
  camera, button, counter, HTML and more) plus five demo rooms (Locations,
  `Rooms` class) with temperature, humidity and activity values. Devices are
  linked to rooms (`LOCATION_ID` and `linkedRoom`) and visible in the regular
  **Devices** and **Locations** sections; properties are configured and class
  methods work.
- **Clock and chime** — `SK_Clock` / `StarterClock`: current time, quiet hours,
  chime counter, optional `say()`; `onNewMinute`, `onNewHour`, `onNewDay`.
- **Time and sun** — `SK_Sun` / `StarterSun` + `SK_SunTimes`: sunrise, sunset,
  civil/nautical/astronomical twilight and `dayPart`, offline.
- **Working modes** — standard `OperationalModes` objects (`Debug`, `Guests`,
  `Vacation`), the `StarterModes` hub and toggle scripts.
- **Scenes** — seven visual scenes on the apartment plan: a home control scene
  (lamp/relay switches, temperature/humidity/thermostat informers, motion
  warning, modes, buttons) and six scenario scenes (Good morning, Good night,
  Movie night, Away, Home, Guests) with action buttons and live elements.
- **Scripts** — welcome message, offline health check, presence simulation on a
  dimmer, two-slot schedule and a report written to a text file.
- **Hints** — a beginner guide in `cms/texts/starter_kit_hints.txt`, the
  `SK_ShowHints` script and per-package hints on the module page.
- **Panel** — the first frontend tab with live cards for the room, light,
  climate, sensors, scenes, modes, scripts and hints.
- **Apartment plan** — an interactive SVG plan (`Plans`): rooms, lamp,
  thermostat, motion, door, window, smoke/leak indicators and live temperature
  and humidity values; elements are clickable.
- **Behaviour templates** — ready `patterns`: voice/text commands (good morning,
  light on/off, temperature, status) and conditional rules (motion turns the
  light on; leak sensor raises an alert).
- **Control menu** — a configured menu on the main page (`commands`): status
  card, lamp switch, brightness slider, relay switch, thermostat target, scene
  buttons, mode switches and help actions.

### Working modes

`StarterModes` keeps a summary of active modes. Modes are regular
`OperationalModes` objects, so they appear in the **Working modes** section:

- **Debug** — marks itself active and writes to the log;
- **Guests** — lights off, comfortable heating;
- **Vacation** — lights and heating off.

Toggle them with `SK_ModeDebug`, `SK_ModeGuest`, `SK_ModeVacation`,
`SK_ModesOff`, or the Guests scene.

### Text files and assets

- Text files are created in `cms/texts/` and are visible in
  **Control panel → Text files**.
- `SK_ShowHints` reads the guide and puts it into `StarterHints.text` for the
  panel.
- `SK_Report` writes a report to `cms/texts/starter_kit_report.txt`.
- The SVG plan and scene background live in `cms/plans/<ID>.svg` and
  `cms/scenes/backgrounds/starter_kit_floorplan.svg`.

## Versions and updates

Packages are versioned internally for safe updates, but versions are not shown
in the interface. The module page provides **Install selected**, **Update
selected**, **Reset selected** and **Uninstall selected** buttons.

Updates are additive and conservative:

- new entities are created;
- missing properties and methods are added to owned classes and objects;
- scripts, layouts and text files are updated only if the user did not edit
  them;
- existing scenes are never rewritten.

The **Reset selected** button safely uninstalls and reinstalls the selected
packages (handy on a test stand or to restore the demo cleanly). Edited entities
are kept, just like on a regular uninstall.

Version history: [`CHANGELOG.md`](CHANGELOG.md) and [`RELEASES.md`](RELEASES.md).

## Package dependencies

- **Devices and rooms** — the base package, no dependencies.
- **Working modes** — requires Devices and rooms.
- **Scenes** and **Scripts** — require Devices and rooms + Working modes.
- **Hints** — requires Devices and rooms.
- **Panel** — requires Devices and rooms, Working modes, Scenes, Scripts and Hints.
- **Apartment plan** — requires Devices and rooms.
- **Behaviour templates** — require Devices and rooms, Working modes, Scenes and
  Scripts.
- **Control menu** — requires Devices and rooms, Working modes, Scenes, Scripts
  and Hints.
- **Clock and chime**, **Time and sun** — no dependencies.

## Safety

- Installation aborts if an entity with the same title already exists.
- Re-installing an installed package is a no-op.
- Uninstall skips renamed, extended or edited entities. **To keep an entity,
  simply rename it before uninstalling** — it stays in the system as yours while
  the rest is removed. The package itself is then considered uninstalled, so
  dependent packages can be removed too.
- Objects and scripts referenced by external scenes, layouts, scripts or methods
  are kept and the references are reported.
- Classes still used by objects or subclasses are never deleted.
- A package cannot be removed while another installed package requires it.
- State, versions and created IDs live in `project_modules.DATA` of the
  `starter_kit` module (serialized `installed` array).

## Compatibility

Built for MajorDoMo alpha (PHP 7.4/8.x, MariaDB/MySQL). The module does not
change the database schema and should survive updates. Tested on alpha `ce7b6f3`.

## Documentation

- [`docs/GUIDE.en.md`](docs/GUIDE.en.md) — beginner guide.
- [`docs/GUIDE.ru.md`](docs/GUIDE.ru.md) — Russian guide.
- [`modules/starter_kit/README.md`](modules/starter_kit/README.md) — package
  format and safety rules.
- [`ROADMAP.md`](ROADMAP.md) — done and next.

## License

MIT — see [`LICENSE`](LICENSE).
