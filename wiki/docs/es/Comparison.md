[🇷🇺 Русский](../ru/Comparison.md) · [🇬🇧 English](../en/Comparison.md) · [🇩🇪 Deutsch](../de/Comparison.md) · [🇫🇷 Français](../fr/Comparison.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Comparison.md)

# Comparación con alternativas

> **Nota:** los nombres de funciones y operaciones se mantienen en ruso (contenido de referencia);
> los números y los 🏆 ganadores son independientes del idioma.

Todas las tablas siguientes se **generan automáticamente** a partir de
benchmarks honestos (`benchmarks/compare.php`) sobre la MISMA operación,
PHP 8.1.34, sin Xdebug.

### 1. Funcionalidad

| Función | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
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

### 2. Seguridad y corrección

| Propiedad | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
|---|---|---|---|---|---|---|---|
| Правильная форма: phenomenon → phenomena | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Правильная форма: index → indices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: matrix → matrices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: cactus → cacti | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Правильная форма: criterion → criteria | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| **Total** | **🏆 5** | 4 | 3 | 2 | 4 | 0 | 0 |

### 3. Rendimiento

_Образование мн. числа 30 выверенных слов, 40 000 раз (минимум из 4)._

| Solución | Tiempo (мс) | Veredicto |
|---|:---:|---|
| 🏆 **CloudCastle** | **82,5** | la más rápida entre las bibliotecas |
| doctrine | 87,2 | alternativa |
| наивно¹ | 161,8 | base (no es una biblioteca) |
| illuminate | 1 098,5 | alternativa |
| symfony | 2 197,3 | alternativa |
| icanboogie | 4 422 | alternativa |

### 4. Uso de memoria

_Память самой библиотеки (не процесса): удержание + рабочий пик на 40 000 операций, изолированный процесс, baseline интерпретатора и автолоадера вычтен._

| Solución | Memoria máxima (KB) | Veredicto |
|---|:---:|---|
| наивно¹ | 1 | base (no es una biblioteca) |
| 🏆 **CloudCastle** | **84** | la más ligera entre las bibliotecas |
| symfony | 86 | alternativa |
| icanboogie | 103 | alternativa |
| doctrine | 297 | alternativa |
| illuminate | 1 055 | alternativa |

¹ La base (llamadas nativas sin solución completa) se muestra para contexto
y no reclama victoria entre las bibliotecas.

---

[🇷🇺 Русский](../ru/Comparison.md) · [🇬🇧 English](../en/Comparison.md) · [🇩🇪 Deutsch](../de/Comparison.md) · [🇫🇷 Français](../fr/Comparison.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Comparison.md)
