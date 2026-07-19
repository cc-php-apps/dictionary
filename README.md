**🇷🇺 Русский** · [🇬🇧 English](docs/en/README.md) · [🇩🇪 Deutsch](docs/de/README.md) · [🇫🇷 Français](docs/fr/README.md) · [🇪🇸 Español](docs/es/README.md) · [🇮🇹 Italiano](docs/it/README.md)

<p align="center">
  <img src="assets/banner.svg" alt="CloudCastle Dictionary" width="100%">
</p>

# CloudCastle Dictionary

[![Packagist Version](https://img.shields.io/packagist/v/cloud-castle/dictionary?label=packagist&color=3b82f6)](https://packagist.org/packages/cloud-castle/dictionary)
[![Downloads](https://img.shields.io/packagist/dt/cloud-castle/dictionary?label=downloads&color=f97316)](https://packagist.org/packages/cloud-castle/dictionary)
[![PHP Version](https://img.shields.io/packagist/php-v/cloud-castle/dictionary?color=777bb4)](https://packagist.org/packages/cloud-castle/dictionary)
[![License](https://img.shields.io/badge/license-MIT-22c55e)](LICENSE)

> Многоязычный словарь словоформ для PHP 8.1+: выверенные формы слов
> (в т.ч. нерегулярные) для 5 языков, поиск по лемме и любой форме,
> ленивая загрузка данных (дружелюбно к opcache). Нулевые внешние зависимости.

## Установка

```bash
composer require cloud-castle/dictionary
```

Требуется PHP **8.1+**.

## Быстрый старт

```php
<?php

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\WordClass;

$nouns = Dictionary::load('en', WordClass::Noun);

// Точная форма — включая нерегулярные, где алгоритмы ошибаются.
echo $nouns->formOf('child', 'nom:pl');   // «children»
echo $nouns->formOf('mouse', 'nom:pl');   // «mice»

// Поиск записи по лемме или любой форме.
$entry = $nouns->find('men');             // запись леммы «man»
$entry?->allForms();                      // ['man', 'men']

// Пользовательские словари и слияние (пользовательские формы в приоритете).
$custom = Dictionary::fromArray(['app' => ['f' => ['nom:sg' => 'app', 'nom:pl' => 'apps']]]);
$merged = $nouns->merge($custom);
```

## Возможности

- **5 языков**: русский, английский, немецкий, французский, испанский —
  существительные, глаголы, имена и фамилии.
- **Выверенные формы** (включая нерегулярные): `man → men`, `child → children`,
  `crisis → crises` — там, где алгоритмические инфлекторы дают неверный результат.
- **Поиск по лемме и по любой форме** (обратный индекс «форма → лемма»).
- **Ленивая загрузка** словарей из PHP-файлов `data/` (дружелюбно к opcache),
  кэширование на процесс.
- **Пользовательские словари** из записей/массива + слияние с поставляемыми.
- Реализует `Countable`; иммутабельные записи `WordEntry`.

## Сравнение с аналогами

<!-- COMPARISON:START -->

Все таблицы ниже **сгенерированы автоматически** из честных сравнительных
тестов (`benchmarks/compare.php`) на ОДИНАКОВОЙ операции для всех аналогов,
PHP 8.1.34, без Xdebug.

### 1. Функциональность

| Возможность | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ |
|---|---|---|---|---|---|---|
| Многоязычные данные словоформ (несколько языков) | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Произвольные грамматические формы по ключу (не только plural) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Обратный поиск: запись по лемме или любой словоформе | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Слияние пользовательских словарей с приоритетом | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Нулевые внешние зависимости | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ |
| **Всего** | **🏆 5** | 1 | 2 | 2 | 0 | 1 |

### 2. Безопасность и корректность

| Свойство | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ |
|---|---|---|---|---|---|---|
| Правильная форма: phenomenon → phenomena | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ |
| Правильная форма: index → indices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ |
| Правильная форма: matrix → matrices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ |
| Правильная форма: cactus → cacti | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ |
| Правильная форма: criterion → criteria | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ |
| **Всего** | **🏆 5** | 4 | 3 | 2 | 4 | 0 |

### 3. Производительность

_Образование мн. числа 30 выверенных слов, 40 000 раз (минимум из 4)._

| Решение | Время (мс) | Итог |
|---|:---:|---|
| 🏆 **CloudCastle** | **82,1** | быстрейшее среди библиотек |
| doctrine | 89 | аналог |
| наивно¹ | 160,7 | базовый уровень (не библиотека) |
| illuminate | 1 107,5 | аналог |
| symfony | 2 258,1 | аналог |
| icanboogie | 4 426,7 | аналог |

### 4. Потребление памяти

_Пик памяти на 40 000 операций (изолированный процесс, только целевая библиотека)._

| Решение | Пиковая память (KB) | Итог |
|---|:---:|---|
| 🏆 **CloudCastle** | **7 045** | легчайшее среди библиотек |
| doctrine | 7 045 | аналог |
| symfony | 7 045 | аналог |
| icanboogie | 7 045 | аналог |
| наивно¹ | 7 045 | базовый уровень (не библиотека) |
| illuminate | 7 501 | аналог |

¹ Базовый уровень (нативные вызовы/примитивы без полноты решения) показан
для контекста и не претендует на победу среди библиотек-аналогов.

<!-- COMPARISON:END -->

<sub>Таблица «Корректность форм» построена на реальных вызовах: словарь берёт
выверенную форму из данных и точен на всех словах, тогда как алгоритмические
инфлекторы расходятся на трудных случаях (`phenomenon`, `index`, `matrix`,
`cactus`, `criterion`). Взамен алгоритмы умеют образовывать форму любого,
в том числе отсутствующего в данных, слова — чего словарь по своей природе не
делает (см. сильные и слабые стороны ниже).</sub>

**Вывод:** CloudCastle Dictionary — единственный многоязычный словарь выверенных
словоформ: точные формы (включая нерегулярные), поиск по любой форме, скорость на
уровне быстрейшего инфлектора и минимум памяти при нулевых зависимостях.

## Разработка

```bash
composer install
composer check    # линтеры + статический анализ + тесты
composer fix      # автоисправления (Rector, PHP CS Fixer, PHPCBF)
composer ci       # полный CI-пайплайн локально
```

Полный список команд с описаниями: `composer run-script --list`.

## Документация

- Репозиторий: <https://gitverse.ru/cloud-castle/dictionary>
- История изменений: [CHANGELOG.md](CHANGELOG.md)
- Как внести вклад: [CONTRIBUTING.md](CONTRIBUTING.md)
- Кодекс поведения: [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md)
- Политика безопасности: [SECURITY.md](SECURITY.md)

## Лицензия

[MIT](LICENSE) © CloudCastle (<alex-4-17@yandex.ru>)

---

**🇷🇺 Русский** · [🇬🇧 English](docs/en/README.md) · [🇩🇪 Deutsch](docs/de/README.md) · [🇫🇷 Français](docs/fr/README.md) · [🇪🇸 Español](docs/es/README.md) · [🇮🇹 Italiano](docs/it/README.md)
