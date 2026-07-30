[🇷🇺 Русский](../ru/Comparison.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Comparison.md) · [🇫🇷 Français](../fr/Comparison.md) · [🇪🇸 Español](../es/Comparison.md) · [🇮🇹 Italiano](../it/Comparison.md)

# Comparison with alternatives

> **Note:** feature and operation names are kept in Russian (authoritative content);
> the numbers and 🏆 winners are language-neutral.

All tables below are **generated automatically** from honest comparative
benchmarks (`benchmarks/compare.php`) over the SAME operation for every alternative,
PHP 8.1.34, without Xdebug.

### 1. Functionality

| Feature | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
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
| **Total** | **🏆 10** | 1 | 2 | 2 | 0 | 1 | 2 |

### 2. Safety and correctness

| Property | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
|---|---|---|---|---|---|---|---|
| Правильная форма: phenomenon → phenomena | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Правильная форма: index → indices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: matrix → matrices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: cactus → cacti | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Правильная форма: criterion → criteria | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| **Total** | **🏆 5** | 4 | 3 | 2 | 4 | 0 | 0 |

### 3. Performance

_Образование мн. числа 30 выверенных слов, 40 000 раз (минимум из 4)._

| Solution | Time (мс) | Verdict |
|---|:---:|---|
| 🏆 **CloudCastle** | **82,5** | fastest among libraries |
| doctrine | 87,2 | alternative |
| наивно¹ | 161,8 | baseline (not a library) |
| illuminate | 1 098,5 | alternative |
| symfony | 2 197,3 | alternative |
| icanboogie | 4 422 | alternative |

### 4. Memory usage

_Память самой библиотеки (не процесса): удержание + рабочий пик на 40 000 операций, изолированный процесс, baseline интерпретатора и автолоадера вычтен._

| Solution | Peak memory (KB) | Verdict |
|---|:---:|---|
| наивно¹ | 1 | baseline (not a library) |
| 🏆 **CloudCastle** | **84** | lightest among libraries |
| symfony | 86 | alternative |
| icanboogie | 103 | alternative |
| doctrine | 297 | alternative |
| illuminate | 1 055 | alternative |

¹ The baseline (native calls/primitives without a complete solution) is shown
for context and does not claim a win among library alternatives.

---

[🇷🇺 Русский](../ru/Comparison.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Comparison.md) · [🇫🇷 Français](../fr/Comparison.md) · [🇪🇸 Español](../es/Comparison.md) · [🇮🇹 Italiano](../it/Comparison.md)
