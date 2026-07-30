**🇷🇺 Русский** · [🇬🇧 English](docs/en/README.md) · [🇩🇪 Deutsch](docs/de/README.md) · [🇫🇷 Français](docs/fr/README.md) · [🇪🇸 Español](docs/es/README.md) · [🇮🇹 Italiano](docs/it/README.md)

<p align="center">
  <img src="assets/banner.svg" alt="CloudCastle Dictionary" width="100%">
</p>

# CloudCastle Dictionary

<!-- BADGES:START -->
[![Packagist Version](https://img.shields.io/packagist/v/cloud-castle/dictionary?label=packagist&color=3b82f6)](https://packagist.org/packages/cloud-castle/dictionary) [![PHP Version](https://img.shields.io/packagist/php-v/cloud-castle/dictionary?color=777bb4)](https://packagist.org/packages/cloud-castle/dictionary) [![License](https://img.shields.io/packagist/l/cloud-castle/dictionary?color=22c55e)](LICENSE) [![Downloads](https://img.shields.io/packagist/dt/cloud-castle/dictionary?label=downloads&color=f97316)](https://packagist.org/packages/cloud-castle/dictionary) [![Monthly Downloads](https://img.shields.io/packagist/dm/cloud-castle/dictionary?label=monthly&color=f97316)](https://packagist.org/packages/cloud-castle/dictionary) [![Stars](https://img.shields.io/packagist/stars/cloud-castle/dictionary?color=eab308)](https://packagist.org/packages/cloud-castle/dictionary) [![Dependents](https://img.shields.io/packagist/dependents/cloud-castle/dictionary?color=8b5cf6)](https://packagist.org/packages/cloud-castle/dictionary)

[![Release](https://img.shields.io/badge/release-v1.2.1-3b82f6)](https://gitverse.ru/cloud-castle/dictionary/releases) [![CI](https://img.shields.io/badge/CI-PHP%208.1%E2%80%938.5-0ea5e9)](https://gitverse.ru/cloud-castle/dictionary/actions) [![Wiki](https://img.shields.io/badge/wiki-%D1%81%D1%82%D1%80%D0%B0%D0%BD%D0%B8%D1%86%D0%B0%20%D0%BD%D0%B0%20%D1%84%D0%B8%D1%87%D1%83-14b8a6)](https://gitverse.ru/cloud-castle/dictionary/wiki) [![Pages](https://img.shields.io/badge/pages-phpDocumentor-6366f1)](https://cloud-castle.gitverse.site/dictionary/) [![Source](https://img.shields.io/badge/gitverse-cloud--castle%2Fdictionary-64748b)](https://gitverse.ru/cloud-castle/dictionary)

[![PHPStan](https://img.shields.io/badge/phpstan-max%2C%200%20%D0%BE%D1%88%D0%B8%D0%B1%D0%BE%D0%BA-brightgreen)](https://gitverse.ru/cloud-castle/dictionary) [![Psalm](https://img.shields.io/badge/psalm-level%201-brightgreen)](https://gitverse.ru/cloud-castle/dictionary) [![PHPMD](https://img.shields.io/badge/phpmd-0%20%D0%BD%D0%B0%D1%80%D1%83%D1%88%D0%B5%D0%BD%D0%B8%D0%B9-brightgreen)](https://gitverse.ru/cloud-castle/dictionary) [![PHPCS](https://img.shields.io/badge/phpcs-PSR--12%2C%200-brightgreen)](https://gitverse.ru/cloud-castle/dictionary) [![Coverage](https://img.shields.io/badge/coverage-100%25-brightgreen)](https://gitverse.ru/cloud-castle/dictionary) [![Infection MSI](https://img.shields.io/badge/Infection%20MSI-100%25-brightgreen)](https://gitverse.ru/cloud-castle/dictionary) [![OpenSSF Scorecard](https://img.shields.io/badge/OpenSSF%20Scorecard-n%2Fa%20%28GitVerse%29-lightgrey)](https://securityscorecards.dev/)
<!-- BADGES:END -->

> Многоязычный словарь словоформ для PHP 8.1+: выверенные формы слов
> (в т.ч. нерегулярные) для 5 языков, поиск по лемме и любой форме,
> согласование словоформы с количеством (CLDR), числа прописью на 5 языках
> без ext-intl, толерантный поиск, слияние пользовательских словарей.
> Нулевые внешние зависимости.

## Установка

```bash
composer require cloud-castle/dictionary
```

Требуется PHP **8.1+**. Расширения не нужны.

## Быстрый старт

```php
<?php

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use CloudCastle\Dictionary\WordClass;

$nouns = Dictionary::load('en', WordClass::Noun);

// Точная форма — включая нерегулярные, где алгоритмы ошибаются.
echo $nouns->formOf('child', 'nom:pl');   // «children»
echo $nouns->formOf('mouse', 'nom:pl');   // «mice»

// Поиск записи по лемме или любой форме.
$entry = $nouns->find('men');             // запись леммы «man»
$entry?->allForms();                      // ['man', 'men']

// Согласование словоформы с количеством (CLDR-правила языка словаря).
$ru = Dictionary::load('ru', WordClass::Noun);
echo $ru->agree(1, 'человек');            // «человек»
echo $ru->agree(2, 'человек');            // «человека»
echo $ru->agree(5, 'человек');            // «человек»  (счётная форма, не «людей»)

// Числа прописью: 5 языков, род, дроби, весь диапазон int — без ext-intl.
echo NumberSpeller::for('ru')->spell(21, Gender::Feminine); // «двадцать одна»
echo NumberSpeller::for('ru')->spellDecimal('3,14');        // «три целых четырнадцать сотых»
echo NumberSpeller::for('fr')->spell(80);                   // «quatre-vingts»
echo NumberSpeller::for('es')->spell(21000);                // «veintiún mil»

// Толерантный поиск: регистр и «ё» ↔ «е».
$ru->findLoose('Ребенок')?->lemma;        // «ребёнок»

// Пользовательские словари и слияние (пользовательские формы в приоритете).
$custom = Dictionary::fromArray(['app' => ['f' => ['nom:sg' => 'app', 'nom:pl' => 'apps']]]);
$merged = $nouns->merge($custom);
```

## Возможности

- **5 языков**: русский, английский, немецкий, французский, испанский —
  существительные, глаголы, имена и фамилии.
- **Выверенные формы** (включая нерегулярные): `man → men`, `child → children`,
  `crisis → crises`, а также русские слова с **беглой гласной** (`отец → отца`,
  `угол → угла`, `любовь → любви`) — там, где алгоритмические инфлекторы ошибаются.
- **Согласование с количеством**: `agree(5, 'яблоко')` → «яблок» по CLDR-правилам
  языка, включая русские счётные формы («пять человек», не «пять людей»).
- **Числа прописью** на 5 языках без ext-intl: род («двадцать одна»), дроби
  («три целых четырнадцать сотых»), весь диапазон int включая `PHP_INT_MIN`.
- **Поиск по лемме и по любой форме** (обратный индекс «форма → лемма») плюс
  **толерантный поиск** без учёта регистра и с отождествлением «ё»/«е».
- **Ленивая загрузка** словарей из PHP-файлов `data/` (дружелюбно к opcache),
  кэширование на процесс.
- **Пользовательские словари** из записей/массива + слияние с поставляемыми;
  экспорт `toArray()`, итерация записей, JSON-сериализация.
- Реализует `Countable`, `IteratorAggregate`, `JsonSerializable`;
  иммутабельные записи `WordEntry`.

Подробнее о каждой возможности — в [wiki](https://gitverse.ru/cloud-castle/dictionary/wiki):
отдельная страница на фичу с примерами, сравнением с аналогами и диаграммой.

## Сравнение с аналогами

<!-- COMPARISON:START -->

Все таблицы ниже **сгенерированы автоматически** из честных сравнительных
тестов (`benchmarks/compare.php`) на ОДИНАКОВОЙ операции для всех аналогов,
PHP 8.1.34, без Xdebug.

### 1. Функциональность

| Возможность | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
|---|---|---|---|---|---|---|---|
| Многоязычные данные словоформ (несколько языков) | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ |
| Произвольные грамматические формы по ключу (не только plural) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Обратный поиск: запись по лемме или любой словоформе | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Слияние пользовательских словарей с приоритетом | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Числа прописью: 5 языков, род, дроби, весь диапазон int | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| Согласование словоформы с количеством (CLDR: 1 яблоко / 5 яблок) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| Толерантный поиск: без учёта регистра и «ё» ↔ «е» | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Экспорт, итерация и JSON-сериализация словаря | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Русские слова с беглой гласной (отец → отца, угол → угла) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Не требует PHP-расширений и внешних зависимостей | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ |
| **Всего** | **🏆 10** | 1 | 2 | 2 | 0 | 1 | 2 |

### 2. Безопасность и корректность

| Свойство | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
|---|---|---|---|---|---|---|---|
| Правильная форма: phenomenon → phenomena | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Правильная форма: index → indices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: matrix → matrices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: cactus → cacti | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Правильная форма: criterion → criteria | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| **Всего** | **🏆 5** | 4 | 3 | 2 | 4 | 0 | 0 |

### 3. Производительность

_Образование мн. числа 30 выверенных слов, 40 000 раз (минимум из 4)._

| Решение | Время (мс) | Итог |
|---|:---:|---|
| 🏆 **CloudCastle** | **82,5** | быстрейшее среди библиотек |
| doctrine | 87,2 | аналог |
| наивно¹ | 161,8 | базовый уровень (не библиотека) |
| illuminate | 1 098,5 | аналог |
| symfony | 2 197,3 | аналог |
| icanboogie | 4 422 | аналог |

### 4. Потребление памяти

_Память самой библиотеки (не процесса): удержание + рабочий пик на 40 000 операций, изолированный процесс, baseline интерпретатора и автолоадера вычтен._

| Решение | Пиковая память (KB) | Итог |
|---|:---:|---|
| наивно¹ | 1 | базовый уровень (не библиотека) |
| 🏆 **CloudCastle** | **84** | легчайшее среди библиотек |
| symfony | 86 | аналог |
| icanboogie | 103 | аналог |
| doctrine | 297 | аналог |
| illuminate | 1 055 | аналог |

### 5. Числа прописью — корректность

| Проверка (реальный вызов) | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
|---|---|---|---|---|---|---|---|
| ru: 1000 → «одна тысяча» | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| ru: 21 в женском роде → «двадцать одна» | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| ru: «3,14» → «три целых четырнадцать сотых» | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| es: 21 000 → «veintiún mil» (апокопа) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| fr: 80 → «quatre-vingts» | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| Весь диапазон int64 прописью (PHP_INT_MAX) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Без служебных символов в словах (de: 101 без soft hyphen) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Всего** | **🏆 7** | 0 | 0 | 0 | 0 | 0 | 5 |

### 6. Числа прописью — производительность

_Число прописью (ru) для 30 чисел, 20 000 раз (минимум из 4)._

| Решение | Время (мс) | Итог |
|---|:---:|---|
| 🏆 **CloudCastle** | **731,7** | быстрейшее решение |
| intl² | 934,8 | аналог |

### 7. Числа прописью — потребление памяти

_Память самой библиотеки (не процесса): удержание + рабочий пик на 20 000 операций, изолированный процесс, baseline вычтен³._

| Решение | Пиковая память (KB) | Итог |
|---|:---:|---|
| 🏆 **intl²** | **1** | легчайшее решение |
| CloudCastle | 74 | аналог |

### 8. Качество кода

_Единые инструменты и настройки проекта прогнаны на исходниках каждого участника; меньше нарушений — лучше. «н/д» — не измеримо из пакета (тесты аналогов не поставляются) либо инструмент не отработал._

| Метрика | CloudCastle | doctrine | symfony | icanboogie | illuminate |
|---|---|---|---|---|---|
| PHPStan (level max + strict), ошибок | **🏆 0** | **🏆 0** | 432 | 28 | 2 341 |
| PHPCS (PSR-12), нарушений | **🏆 0** | 3 | 188 | 11 | 384 |
| PHPMD (правила проекта), нарушений | **🏆 0** | 10 | 113 | 16 | н/д |
| Покрытие строк тестами, % | **100** | н/д | н/д | н/д | н/д |
| Infection MSI (мутации), % | **100** | н/д | н/д | н/д | н/д |
| **Побед** | **🏆 3** | 1 | 0 | 0 | 0 |

¹ Базовый уровень (нативные вызовы/примитивы без полноты решения) показан
для контекста и не претендует на победу среди библиотек-аналогов.
² ext-intl (ICU) — расширение PHP, а не устанавливаемая composer-библиотека; включено в сравнение как сильнейший спеллер-аналог.
³ Правила ICU живут в нативной памяти расширения (вне PHP-кучи): PHP-замер видит только лёгкую обвязку intl, поэтому его число не отражает фактическую память данных ICU.

<!-- COMPARISON:END -->

<sub>Таблица «Корректность форм» построена на реальных вызовах: словарь берёт
выверенную форму из данных и точен на всех словах, тогда как алгоритмические
инфлекторы расходятся на трудных случаях (`phenomenon`, `index`, `matrix`,
`cactus`, `criterion`). Взамен алгоритмы умеют образовывать форму любого,
в том числе отсутствующего в данных, слова — чего словарь по своей природе не
делает (см. сильные и слабые стороны ниже).</sub>

**Вывод:** CloudCastle Dictionary — единственный пакет сравнения, сочетающий
словарь выверенных словоформ, согласование с количеством и числа прописью на
5 языках: точные формы, скорость выше быстрейшего инфлектора и спеллера ICU,
минимум памяти при нулевых зависимостях.

## Сильные и слабые стороны — честно

**Сильные стороны:**

- точность словаря на нерегулярных словах — 100 % (данные, не эвристика);
- числа прописью без ext-intl — работает на хостингах без ICU, покрывает весь
  диапазон `int` (ICU отказывается от `PHP_INT_MAX`);
- согласование с количеством одной строкой — `agree(5, 'яблоко')`;
- нулевые зависимости, ленивые данные, opcache-дружелюбно.

**Слабые стороны:**

- словарь **не образует** формы слов, которых нет в данных, — для произвольных
  слов нужен алгоритмический инфлектор (`cloud-castle/inflector`,
  `doctrine/inflector`);
- поставляемые словари покрывают нерегулярную лексику, а не весь язык:
  для полного покрытия подключайте собственные данные через `fromArray()`;
- спеллер пишет кардинальные числительные; порядковые («двадцать первый»)
  не поддержаны.

**Где применять:**

- **Финтех, документы, отчёты** — суммы и количества прописью (`spell`,
  `spellDecimal`), согласованные строки («5 платежей», «21 запись») — `agree`.
- **UI/уведомления** — правильные формы при счётчиках (`agree`), «ё»-толерантный
  поиск пользовательского ввода (`findLoose`).
- **Морфологически тяжёлые тексты** (ru/de/fr/es) — точные словарные формы там,
  где англоцентричные инфлекторы ошибаются.
- **Не подходит**: генерация форм произвольной лексики «на лету» — берите
  алгоритмический инфлектор и словарь вместе (словарь выигрывает на точности,
  инфлектор — на покрытии).

## Разработка

```bash
composer install
composer check    # линтеры + статический анализ + тесты
composer fix      # автоисправления (Rector, PHP CS Fixer, PHPCBF)
composer ci       # полный CI-пайплайн локально
```

Качество: покрытие строк **100 %**, Infection **MSI 100 %** (все мутанты убиты),
PHPStan max + strict, Psalm level 1, PHPMD, Deptrac, PSR-12.
Полный список команд с описаниями: `composer run-script --list`.

## Документация

- Репозиторий: <https://gitverse.ru/cloud-castle/dictionary>
- Wiki (страница на каждую фичу): <https://gitverse.ru/cloud-castle/dictionary/wiki>
- История изменений: [CHANGELOG.md](CHANGELOG.md)
- Обновление версий: [UPGRADING.md](UPGRADING.md)
- Как внести вклад: [CONTRIBUTING.md](CONTRIBUTING.md)
- Кодекс поведения: [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md)
- Политика безопасности: [SECURITY.md](SECURITY.md)

## Лицензия

[MIT](LICENSE) © CloudCastle (<alex-4-17@yandex.ru>)

---

**🇷🇺 Русский** · [🇬🇧 English](docs/en/README.md) · [🇩🇪 Deutsch](docs/de/README.md) · [🇫🇷 Français](docs/fr/README.md) · [🇪🇸 Español](docs/es/README.md) · [🇮🇹 Italiano](docs/it/README.md)
