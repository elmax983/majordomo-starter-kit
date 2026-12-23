## Starter Kit v0.1.2 (in development)

### Русский

Текущая версия в разработке. Публичного релиза пока нет.

**Что внутри**

- Восемь наборов: базовые сущности, режимы работы, сцены, скрипты, подсказки,
  панель, часы и солнце.
- Штатные сущности MajorDoMo: классы, объекты, свойства, методы, скрипты, сцены,
  `OperationalModes`, шаблоны классов, текстовые файлы, страницы фронтенда.
- Зависимости и порядок установки, защита от удаления зависимых наборов.
- Безопасное удаление: изменённые пользователем сущности остаются.
- Версии пакетов и аддитивные обновления.
- Локализация RU/EN без изменений словарей ядра.
- Статический валидатор пакетов и smoke-тест установщика.
- Безопасное удаление учитывает внешние ссылки из сцен, макетов, скриптов и
  методов.
- Кнопка «Сбросить выбранные» (безопасное удаление + установка) на странице
  модуля.
- Двуязычные README и гайд для начинающих; схемы интерфейса на русском и
  английском.

**Версии пакетов:** `basic_entities` 1, `clock_chime` 1, `sun_times` 1,
`modes` 1, `scenes` 2, `scripts` 2, `hints` 1, `panel` 2.

**Требования:** MajorDoMo alpha, PHP 7.4/8.x, MariaDB/MySQL. Ядро и схема БД не
изменяются.

### English

Current development version. There is no public release yet.

**Highlights**

- Eight packages: basic entities, working modes, scenes, scripts, hints, panel,
  clock and sun.
- Regular MajorDoMo entities: classes, objects, properties, methods, scripts,
  scenes, `OperationalModes`, class templates, text files and frontend pages.
- Dependencies and install order, reverse-dependency protection.
- Safe uninstall: user-edited entities are kept.
- Package versions and additive updates.
- RU/EN localization without touching core dictionaries.
- Static package validator and installer smoke test.
- Safe uninstall accounts for external references in scenes, layouts, scripts and methods.
- Reset selected action (safe uninstall + install) on the module page.
- Bilingual READMEs and a beginner guide with Russian and English UI mockups.

**Package versions:** `basic_entities` 1, `clock_chime` 1, `sun_times` 1,
`modes` 1, `scenes` 2, `scripts` 2, `hints` 1, `panel` 2.

**Requirements:** MajorDoMo alpha, PHP 7.4/8.x, MariaDB/MySQL. No core or schema
changes.
