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

Сравнение с пятью алгоритмическими инфлекторами по четырём осям. Точность и
интероперабельность подтверждены `tests/Integration/CompetitorInteroperabilityTest.php`;
производительность и память измерены в изолированных процессах (200 000
получений формы слова, минимум из четырёх прогонов, PHP 8.1, без Xdebug).

### Функциональность

| Возможность | 🏆 CloudCastle | doctrine/inflector | symfony/string | icanboogie/inflector | illuminate/support |
|---|:---:|:---:|:---:|:---:|:---:|
| Выверенные нерегулярные формы | ✅ словарь | ⚠️ список правил | ⚠️ список правил | ⚠️ | ⚠️ |
| Поддержка ≥5 языков | ✅ ru/en/de/fr/es | ❌ преим. en | ⚠️ en/fr | ⚠️ | ❌ en |
| Поиск по любой форме (форма → лемма) | ✅ | ❌ | ❌ | ❌ | ❌ |
| Части речи (сущ./глаг./имена) | ✅ | ❌ только сущ. | ❌ | ❌ | ❌ |
| Пользовательские словари + слияние | ✅ | ❌ | ❌ | ❌ | ❌ |
| Ленивая загрузка / opcache-friendly | ✅ | n/a | n/a | n/a | n/a |
| Внешние зависимости | ✅ 0 | 0 | несколько | 0 | много |
| **Охват** | **🏆 полный** | базовый | средний | базовый | базовый |

### Точность (нерегулярное множественное число)

| Язык | 🏆 CloudCastle | doctrine/inflector | symfony/string |
|---|:---:|:---:|:---:|
| Английский (30 слов) | **🏆 100 %** | 97 % | 90 % |
| Немецкий (21 слово) | **🏆 100 %** | 0 % | 0 % |
| Испанский (20 слов) | **🏆 100 %** | 65 % | 55 % |

<sub>Алгоритмические инфлекторы англоцентричны: немецкого нет вовсе, испанский —
частично. Словарь точен во всех поставляемых языках по построению.</sub>

### Производительность

| Пакет | Время (200 000× получение формы) | Итог |
|---|:---:|---|
| 🏆 **CloudCastle** (`formOf`, O(1)) | **18,3 мс** | **быстрейший** |
| doctrine/inflector (`pluralize`) | 19,7 мс | наравне, но только английский |
| symfony/string (`pluralize`) | 363,3 мс | в 20× медленнее |

### Использование памяти

| Пакет | Пиковый footprint | Загруженный словарь | Итог |
|---|:---:|:---:|---|
| 🏆 **CloudCastle** | **6 925 KB** | 65 KB (en/noun, лениво) | **минимум; данные разделяются opcache** |
| doctrine/inflector | 6 925 KB | правила в коде | наравне, но без словаря |
| symfony/string | 7 000+ KB | правила в коде | тяжелее, тянет зависимости |

**Вывод:** CloudCastle Dictionary — единственный многоязычный словарь выверенных
словоформ: 100 % точность во всех языках, поиск по любой форме, скорость на
уровне быстрейшего алгоритма (и в 20× быстрее symfony) при нулевых зависимостях.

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
