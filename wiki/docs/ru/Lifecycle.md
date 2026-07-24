**🇷🇺 Русский** · [🇬🇧 English](../en/Lifecycle.md)

# Жизненный цикл

## Жизненный цикл словаря

```mermaid
flowchart TD
    A["Dictionary::load(язык, класс)"] --> B{"валидация кода языка<br>ISO 639 [a-z]{2,3}"}
    B -- нет --> X["UnknownDictionaryException"]
    B -- да --> C{"кэш процесса<br>язык → класс"}
    C -- есть --> R["готовый словарь"]
    C -- нет --> D{"файл data/&lt;язык&gt;/&lt;класс&gt;.php"}
    D -- нет --> X
    D -- да --> E["require (opcache)"]
    E --> F["иммутабельный Dictionary<br>+ жадный индекс форм"]
    F --> R
    R --> G["find / formOf / agree"]
    G --> H{"нужен обратный или<br>нормализованный индекс?"}
    H -- "первый вызов" --> I["ленивое построение"]
    I --> G
    U["fromArray / fromEntries"] --> F
    R --> M["merge(пользовательский)"]
    M --> F
```

Ключевые свойства цикла:

- **Иммутабельность** — словарь не меняется после создания; `merge()`
  порождает новый экземпляр.
- **Ленивость** — данные читаются при первом обращении к паре «язык/класс»;
  обратный и нормализованный индексы строятся при первом использовании.
- **Кэш процесса** — повторные `load()` бесплатны; PHP-файлы данных
  разделяются между воркерами через opcache.

## Жизненный цикл спеллера

```mermaid
flowchart TD
    A["NumberSpeller::for(язык)"] --> B{"валидация кода языка"}
    B -- нет --> X["UnknownDictionaryException"]
    B -- да --> C{"кэш процесса"}
    C -- есть --> R["спеллер языка"]
    C -- нет --> D["require data/&lt;язык&gt;/numeral.php"]
    D --> E["языковой спеллер<br>(Russian/English/German/French/Spanish)"]
    E --> R
    R --> S["spell(n, род)"]
    R --> T["spellDecimal('3,14')"]
    S --> G["целочисленные группы разрядов"]
    G --> W["правила языка + слова данных"]
    W --> OUT["строка прописью"]
    T --> V{"строгий разбор строки"}
    V -- мусор --> Y["UnsupportedNumberException"]
    V -- ок --> W
```

## Жизненный цикл релиза пакета

```mermaid
flowchart LR
    DEV["ветка feat/*"] --> CI["quality: матрица PHP 8.1–8.5<br>линтеры, статанализ, тесты"]
    CI --> CMP["comparison: честные замеры<br>автогенерация таблиц"]
    CMP --> PR["PR → main"]
    PR --> TAG["тег vX.Y.Z + релиз"]
    TAG --> PKG["publish: обновление Packagist"]
    TAG --> DOCS["docs: phpDocumentor → Pages"]
```

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Lifecycle.md)
