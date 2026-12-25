# Releases

Release notes for MajorDoMo Starter Kit.

## v1.0.0 — 2026-12-25

First public release of MajorDoMo Starter Kit. Verified on a MajorDoMo alpha
stand. The release asset `starter_kit.tar.gz` is a clean Market archive.

### Русский

Первый публичный релиз MajorDoMo Starter Kit 1.0.0. Проверен на стенде
MajorDoMo alpha. Ассет релиза `starter_kit.tar.gz` — чистый архив для Market.

**Что внутри**

- Одиннадцать наборов: устройства и комнаты, режимы, сцены, скрипты, подсказки,
  панель, план квартиры, шаблоны поведения, меню управления, часы и солнце.
- 34 настоящих простых устройства всех типов модуля `devices` и пять
  демо-комнат в «Расположении» (класс `Rooms`) с привязкой устройств к комнатам.
- Семь визуальных сцен на SVG-плане: управление домом и шесть сценариев.
- Интерактивный SVG-план, восемь шаблонов поведения и настроенное меню
  управления на основной странице.
- Зависимости, порядок установки и защита от удаления зависимых наборов.
- Безопасное удаление: изменённые и переименованные сущности остаются как
  пользовательские, остальное удаляется; пакет при этом не блокирует зависимости.
- Кнопка «Сбросить выбранные» (безопасное удаление + установка).
- Локализация RU/EN без изменений словарей ядра.
- Статический валидатор пакетов и smoke-тест установщика.

**Установка через Market:** Market → Добавить вручную → выбрать
`starter_kit.tar.gz` → после распаковки открыть модуль Starter Kit и установить
нужные наборы. Архив также можно использовать как `REPOSITORY_URL` в каталоге
модулей.

**Требования:** MajorDoMo alpha, PHP 7.4/8.x, MariaDB/MySQL. Ядро и схема БД не
изменяются.

### English

First public release of MajorDoMo Starter Kit 1.0.0. Verified on a MajorDoMo
alpha stand. The release asset `starter_kit.tar.gz` is a clean Market archive.

**Highlights**

- Eleven packages: devices and rooms, modes, scenes, scripts, hints, panel,
  apartment plan, behaviour templates, control menu, clock and sun.
- 34 real simple devices of every `devices` module type and five demo Locations
  (`Rooms` class) with device-room links.
- Seven visual scenes on an SVG floor plan: home control plus six scenarios.
- Interactive SVG apartment plan, eight behaviour templates and a configured
  control menu on the main page.
- Dependencies, install order and reverse-dependency protection.
- Safe uninstall: modified and renamed entities stay as user entities, the rest
  is removed; the package no longer blocks dependent packages.
- Reset selected action (safe uninstall + install).
- RU/EN localization without touching core dictionaries.
- Static package validator and installer smoke test.

**Market installation:** Market → Add update manually → select
`starter_kit.tar.gz` → after unpacking open the Starter Kit module and install
the desired packages. The archive can also be used as `REPOSITORY_URL` in the
module catalog.

**Requirements:** MajorDoMo alpha, PHP 7.4/8.x, MariaDB/MySQL. No core or schema
changes.

## How to publish a release

1. Update package versions and `CHANGELOG.md`.
2. Run the checks:

   ```sh
   php tests/package_validate.php
   php tests/installer_smoke.php
   find modules tests -name '*.php' -print0 | xargs -0 -n1 php -l
   ```

3. Commit and tag:

   ```sh
   git tag -a v1.0.0 -m "Starter Kit v1.0.0"
   git push origin main
   git push origin v1.0.0
   ```

4. The GitHub Actions workflow `.github/workflows/release.yml` runs the checks,
   builds `dist/starter_kit.tar.gz` and creates/updates the GitHub release from
   `docs/release-notes.md` with the archive attached automatically.

If the workflow is unavailable, create the release manually from the tag and
paste the matching section above.

## Versioning rules

- Module releases use semantic versions (`v1.0.0`, `v1.1.0`, `v2.0.0`).
- Package versions stay integer and grow independently.
- Package versions are integers and only grow.
- Adding entities/properties/methods → minor package bump.
- Changing or removing existing entities → requires an uninstall/install note in
  the release notes.
