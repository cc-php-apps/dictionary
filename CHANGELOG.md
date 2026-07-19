**🇷🇺 Русский** · [🇬🇧 English](docs/en/CHANGELOG.md) · [🇩🇪 Deutsch](docs/de/CHANGELOG.md) · [🇫🇷 Français](docs/fr/CHANGELOG.md) · [🇪🇸 Español](docs/es/CHANGELOG.md) · [🇮🇹 Italiano](docs/it/CHANGELOG.md)

<p align="center">
  <img src="assets/banner.svg" alt="CloudCastle Dictionary" width="100%">
</p>

# История изменений

Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/),
версионирование — [SemVer](https://semver.org/lang/ru/).

## [Unreleased]

## [1.1.1] - 2026-07-19

### Исправлено

- Замер памяти в сравнительных тестах переведён на ИЗОЛЯЦИЮ (ленивые фабрики +
  захардкоженный список слов): при `--memory <target>` в процесс попадает только
  целевая библиотека, а не все инфлекторы и наш словарь сразу. Таблица памяти
  перегенерирована честно; cloud-castle остаётся легчайшим среди библиотек.

## [1.1.0] - 2026-07-19

### Добавлено

- Система честных сравнительных тестов (`benchmarks/compare.php`): образование мн.
  числа выверенных слов шестью решениями (doctrine, symfony/string, icanboogie,
  illuminate + наивное правило) на одной операции, отдельная проверка корректности
  на трудных словах реальными вызовами, замер производительности и памяти.
- Автогенерация четырёх сравнительных таблиц (возможности, корректность форм,
  производительность, память) в README, wiki и `doc/guide` (`composer docs:build`);
  воркфлоу `Comparison` перегенерирует их после успешного прохождения Quality.
- Корневые файлы `CITATION.cff`, `GOVERNANCE.md`, `SUPPORT.md`, `UPGRADING.md`, `CNAME`.

### Изменено

- Осмысленное `description` в `composer.json` вместо шаблонной заглушки.

## [1.0.5] - 2026-07-18

### Добавлено

- Честные сравнительные таблицы против пяти популярных аналогов по четырём осям
  (функциональность, производительность, безопасность, потребление памяти).
- Интеграционные интероп-тесты совместимости с конкурентами.

### Изменено

- Переработанный README с примерами использования и выводами сравнения.

## [0.1.0] - 2026-07-17

### Добавлено

- Первоначальный скелет пакета: структура каталогов, стек качества, CI/CD GitVerse.

---

**🇷🇺 Русский** · [🇬🇧 English](docs/en/CHANGELOG.md) · [🇩🇪 Deutsch](docs/de/CHANGELOG.md) · [🇫🇷 Français](docs/fr/CHANGELOG.md) · [🇪🇸 Español](docs/es/CHANGELOG.md) · [🇮🇹 Italiano](docs/it/CHANGELOG.md)
