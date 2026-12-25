## MajorDoMo Starter Kit v1.0.0 — 2026-12-25

Первый публичный релиз. Архив для Market: **`starter_kit.tar.gz`** (asset этого
релиза).

### Русский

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
  пользовательские, остальное удаляется; пакет не блокирует зависимости.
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

First public release. Market archive: **`starter_kit.tar.gz`** (asset of this
release).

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
