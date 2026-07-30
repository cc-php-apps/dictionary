[🇷🇺 Русский](../ru/Comparison.md) · [🇬🇧 English](../en/Comparison.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Comparison.md) · [🇪🇸 Español](../es/Comparison.md) · [🇮🇹 Italiano](../it/Comparison.md)

# Vergleich mit Alternativen

> **Hinweis:** Funktions- und Operationsnamen bleiben auf Russisch (maßgeblicher Inhalt);
> die Zahlen und 🏆 Gewinner sind sprachneutral.

Alle Tabellen unten werden **automatisch generiert** aus ehrlichen
Vergleichs-Benchmarks (`benchmarks/compare.php`) über DIESELBE Operation,
PHP 8.1.34, ohne Xdebug.

### 1. Funktionalität

| Funktion | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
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
| **Gesamt** | **🏆 10** | 1 | 2 | 2 | 0 | 1 | 2 |

### 2. Sicherheit und Korrektheit

| Eigenschaft | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
|---|---|---|---|---|---|---|---|
| Правильная форма: phenomenon → phenomena | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Правильная форма: index → indices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: matrix → matrices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: cactus → cacti | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Правильная форма: criterion → criteria | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| **Gesamt** | **🏆 5** | 4 | 3 | 2 | 4 | 0 | 0 |

### 3. Leistung

_Образование мн. числа 30 выверенных слов, 40 000 раз (минимум из 4)._

| Lösung | Zeit (мс) | Ergebnis |
|---|:---:|---|
| 🏆 **CloudCastle** | **82,5** | schnellste unter den Bibliotheken |
| doctrine | 87,2 | Alternative |
| наивно¹ | 161,8 | Basiswert (keine Bibliothek) |
| illuminate | 1 098,5 | Alternative |
| symfony | 2 197,3 | Alternative |
| icanboogie | 4 422 | Alternative |

### 4. Speicherverbrauch

_Память самой библиотеки (не процесса): удержание + рабочий пик на 40 000 операций, изолированный процесс, baseline интерпретатора и автолоадера вычтен._

| Lösung | Spitzenspeicher (KB) | Ergebnis |
|---|:---:|---|
| наивно¹ | 1 | Basiswert (keine Bibliothek) |
| 🏆 **CloudCastle** | **84** | leichteste unter den Bibliotheken |
| symfony | 86 | Alternative |
| icanboogie | 103 | Alternative |
| doctrine | 297 | Alternative |
| illuminate | 1 055 | Alternative |

¹ Der Basiswert (native Aufrufe ohne vollständige Lösung) dient dem Kontext
und beansprucht keinen Sieg unter den Bibliotheken.

---

[🇷🇺 Русский](../ru/Comparison.md) · [🇬🇧 English](../en/Comparison.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Comparison.md) · [🇪🇸 Español](../es/Comparison.md) · [🇮🇹 Italiano](../it/Comparison.md)
