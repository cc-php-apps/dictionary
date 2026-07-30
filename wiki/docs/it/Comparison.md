[🇷🇺 Русский](../ru/Comparison.md) · [🇬🇧 English](../en/Comparison.md) · [🇩🇪 Deutsch](../de/Comparison.md) · [🇫🇷 Français](../fr/Comparison.md) · [🇪🇸 Español](../es/Comparison.md) · **🇮🇹 Italiano**

# Confronto con le alternative

> **Nota:** i nomi di funzioni e operazioni restano in russo (contenuto di riferimento);
> i numeri e i 🏆 vincitori sono indipendenti dalla lingua.

Tutte le tabelle seguenti sono **generate automaticamente** da
benchmark onesti (`benchmarks/compare.php`) sulla STESSA operazione,
PHP 8.1.34, senza Xdebug.

### 1. Funzionalità

| Funzione | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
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
| **Totale** | **🏆 10** | 1 | 2 | 2 | 0 | 1 | 2 |

### 2. Sicurezza e correttezza

| Proprietà | 🏆 CloudCastle | doctrine | symfony | icanboogie | illuminate | наивно¹ | intl² |
|---|---|---|---|---|---|---|---|
| Правильная форма: phenomenon → phenomena | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Правильная форма: index → indices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: matrix → matrices | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Правильная форма: cactus → cacti | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Правильная форма: criterion → criteria | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| **Totale** | **🏆 5** | 4 | 3 | 2 | 4 | 0 | 0 |

### 3. Prestazioni

_Образование мн. числа 30 выверенных слов, 40 000 раз (минимум из 4)._

| Soluzione | Tempo (мс) | Verdetto |
|---|:---:|---|
| 🏆 **CloudCastle** | **82,5** | la più veloce tra le librerie |
| doctrine | 87,2 | alternativa |
| наивно¹ | 161,8 | base (non è una libreria) |
| illuminate | 1 098,5 | alternativa |
| symfony | 2 197,3 | alternativa |
| icanboogie | 4 422 | alternativa |

### 4. Uso della memoria

_Память самой библиотеки (не процесса): удержание + рабочий пик на 40 000 операций, изолированный процесс, baseline интерпретатора и автолоадера вычтен._

| Soluzione | Memoria di picco (KB) | Verdetto |
|---|:---:|---|
| наивно¹ | 1 | base (non è una libreria) |
| 🏆 **CloudCastle** | **84** | la più leggera tra le librerie |
| symfony | 86 | alternativa |
| icanboogie | 103 | alternativa |
| doctrine | 297 | alternativa |
| illuminate | 1 055 | alternativa |

¹ La base (chiamate native senza soluzione completa) è mostrata per contesto
e non rivendica la vittoria tra le librerie.

---

[🇷🇺 Русский](../ru/Comparison.md) · [🇬🇧 English](../en/Comparison.md) · [🇩🇪 Deutsch](../de/Comparison.md) · [🇫🇷 Français](../fr/Comparison.md) · [🇪🇸 Español](../es/Comparison.md) · **🇮🇹 Italiano**
