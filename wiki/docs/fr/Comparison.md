[🇷🇺 Русский](../ru/Comparison.md) · [🇬🇧 English](../en/Comparison.md) · [🇩🇪 Deutsch](../de/Comparison.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Comparison.md) · [🇮🇹 Italiano](../it/Comparison.md)

# Comparaison avec les alternatives

> **Note :** les noms des fonctions et opérations restent en russe (contenu de référence) ;
> les chiffres et les 🏆 gagnants sont indépendants de la langue.

Tous les tableaux ci-dessous sont **générés automatiquement** à partir de
benchmarks honnêtes (`benchmarks/compare.php`) sur la MÊME opération,
PHP 8.1.34, sans Xdebug.

### 1. Fonctionnalité

| Fonction | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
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

### 2. Sûreté et exactitude

| Propriété | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
|---|---|---|---|---|---|---|---|
| Правильная форма: phenomenon → phenomena | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Правильная форма: index → indices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: matrix → matrices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: cactus → cacti | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Правильная форма: criterion → criteria | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| **Total** | **🏆 5** | 4 | 3 | 2 | 4 | 0 | 0 |

### 3. Performance

_Образование мн. числа 30 выверенных слов, 40 000 раз (минимум из 4)._

| Solution | Temps (мс) | Verdict |
|---|:---:|---|
| 🏆 **CloudCastle** | **82,5** | la plus rapide parmi les bibliothèques |
| doctrine | 87,2 | alternative |
| наивно¹ | 161,8 | référence (pas une bibliothèque) |
| illuminate | 1 098,5 | alternative |
| symfony | 2 197,3 | alternative |
| icanboogie | 4 422 | alternative |

### 4. Utilisation mémoire

_Память самой библиотеки (не процесса): удержание + рабочий пик на 40 000 операций, изолированный процесс, baseline интерпретатора и автолоадера вычтен._

| Solution | Mémoire de pointe (KB) | Verdict |
|---|:---:|---|
| наивно¹ | 1 | référence (pas une bibliothèque) |
| 🏆 **CloudCastle** | **84** | la plus légère parmi les bibliothèques |
| symfony | 86 | alternative |
| icanboogie | 103 | alternative |
| doctrine | 297 | alternative |
| illuminate | 1 055 | alternative |

¹ La référence (appels natifs sans solution complète) est montrée pour le contexte
et ne prétend pas gagner parmi les bibliothèques.

---

[🇷🇺 Русский](../ru/Comparison.md) · [🇬🇧 English](../en/Comparison.md) · [🇩🇪 Deutsch](../de/Comparison.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Comparison.md) · [🇮🇹 Italiano](../it/Comparison.md)
