<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary;

use CloudCastle\Dictionary\Exception\InvalidEntryException;
use CloudCastle\Dictionary\Exception\UnknownDictionaryException;
use Countable;

/**
 * Словарь словоформ: поиск по лемме и любой форме со словарной точностью.
 *
 * Поставляемые словари загружаются лениво из PHP-файлов `data/` (дружелюбно
 * к opcache) и кэшируются на процесс. Пользовательские словари создаются
 * из записей ({@see fromEntries()}) или компактных данных ({@see fromArray()})
 * и объединяются с поставляемыми ({@see merge()}) — пользовательские записи
 * имеют приоритет.
 */
final class Dictionary implements Countable
{
    /**
     * Кэш загруженных поставляемых словарей на процесс.
     *
     * @var array<string, self>
     */
    private static array $loaded = [];

    /**
     * Обратный индекс «форма → лемма»; строится лениво при первом поиске.
     *
     * @var array<string, string>|null
     */
    private ?array $formIndex = null;

    /**
     * Индекс «слово → [ключ → форма]» для {@see formOf()}.
     *
     * Строится жадно в конструкторе: горячий путь formOf() остаётся
     * одним свойством и двумя lookup'ами без ленивой проверки.
     *
     * @var array<string, array<string, string>>
     */
    private readonly array $flatIndex;

    /**
     * @param array<string, WordEntry> $entries записи по леммам
     */
    private function __construct(private readonly array $entries)
    {
        $this->flatIndex = $this->buildFlatIndex();
    }

    /**
     * Поставляемый словарь для языка и класса слов (лениво, с кэшем).
     *
     * @param string $language код языка («ru», «en», …)
     * @param WordClass $wordClass класс слов
     *
     * @throws UnknownDictionaryException если словаря нет в поставке
     */
    public static function load(string $language, WordClass $wordClass): self
    {
        // Код языка попадает в путь файла данных: строгий формат ISO 639
        // (2–3 строчные буквы) исключает выход за пределы каталога data/.
        if (preg_match('/^[a-z]{2,3}$/', $language) !== 1) {
            throw UnknownDictionaryException::missing($language, $wordClass->value);
        }

        $key = $language . '/' . $wordClass->value;

        if (isset(self::$loaded[$key])) {
            return self::$loaded[$key];
        }

        $path = self::dataPath($language, $wordClass);

        if (!is_file($path)) {
            throw UnknownDictionaryException::missing($language, $wordClass->value);
        }

        /** @var array<string, array{g?: string, f?: array<string, string>, a?: bool}> $raw */
        $raw = require $path;

        return self::$loaded[$key] = self::fromArray($raw);
    }

    /**
     * Пары «язык/класс» словарей, входящих в поставку пакета.
     *
     * @return list<string> например `['en/noun', 'ru/name', 'ru/noun', …]`
     */
    public static function available(): array
    {
        $found = glob(\dirname(__DIR__) . '/data/*/*.php');
        $found = $found === false ? [] : $found;

        $pairs = [];

        // glob без GLOB_NOSORT возвращает пути отсортированными —
        // дополнительная сортировка не нужна
        foreach ($found as $path) {
            $pairs[] = basename(\dirname($path)) . '/' . basename($path, '.php');
        }

        return $pairs;
    }

    /**
     * Словарь из компактных данных: `лемма => [g, f, a]`.
     *
     * Числовые леммы («007») PHP хранит int-ключами — приводятся к строке.
     *
     * @param array<array-key, array{g?: string, f?: array<string, string>, a?: bool}> $data компактные записи
     */
    public static function fromArray(array $data): self
    {
        $entries = [];

        foreach ($data as $lemma => $item) {
            $lemma = (string) $lemma;
            $entries[$lemma] = WordEntry::fromArray($lemma, $item);
        }

        return new self($entries);
    }

    /**
     * Словарь из готовых записей.
     *
     * @param list<WordEntry> $entries записи (леммы не должны повторяться)
     *
     * @throws InvalidEntryException при дубликате леммы
     */
    public static function fromEntries(array $entries): self
    {
        $byLemma = [];

        foreach ($entries as $entry) {
            if (isset($byLemma[$entry->lemma])) {
                throw InvalidEntryException::duplicateLemma($entry->lemma);
            }

            $byLemma[$entry->lemma] = $entry;
        }

        return new self($byLemma);
    }

    /**
     * Запись по лемме или любой словоформе; null, если слова нет в словаре.
     *
     * Поиск по лемме — O(1); по прочим формам — O(1) после ленивого
     * построения обратного индекса при первом обращении.
     *
     * @param string $word лемма или любая словоформа
     *
     * @return ?WordEntry запись словаря либо null, если слова нет
     */
    public function find(string $word): ?WordEntry
    {
        $entry = $this->entries[$word] ?? null;

        if ($entry !== null) {
            return $entry;
        }

        $index = $this->formIndex ??= $this->buildFormIndex();
        $lemma = $index[$word] ?? null;

        return $lemma === null ? null : $this->entries[$lemma];
    }

    /**
     * Запись строго по лемме; null, если леммы нет.
     *
     * @param string $lemma начальная форма слова
     *
     * @return ?WordEntry запись словаря либо null, если леммы нет
     */
    public function findByLemma(string $lemma): ?WordEntry
    {
        return $this->entries[$lemma] ?? null;
    }

    /**
     * Словоформа слова за один вызов: `formOf('child', 'nom:pl')` → «children».
     *
     * Эквивалентен `find($word)?->form($key)`, но работает через ленивый
     * индекс словоформ без промежуточного объекта записи.
     *
     * @param string $word лемма или любая словоформа
     * @param string $key ключ запрашиваемой формы
     *
     * @return ?string запрошенная словоформа либо null, если её нет
     */
    public function formOf(string $word, string $key): ?string
    {
        return $this->flatIndex[$word][$key] ?? null;
    }

    /**
     * Есть ли слово (лемма или форма) в словаре.
     *
     * @param string $word лемма или любая словоформа
     *
     * @return bool true, если слово присутствует в словаре
     */
    public function has(string $word): bool
    {
        return $this->find($word) instanceof \CloudCastle\Dictionary\WordEntry;
    }

    /**
     * Новый словарь: записи текущего плюс записи `$other`.
     *
     * При совпадении лемм запись `$other` замещает текущую — так
     * пользовательский словарь уточняет поставляемый.
     *
     * @param self $other словарь, записи которого имеют приоритет
     */
    public function merge(self $other): self
    {
        return new self([...$this->entries, ...$other->entries]);
    }

    /**
     * Все леммы словаря.
     *
     * @return list<string>
     */
    public function lemmas(): array
    {
        return array_keys($this->entries);
    }

    /**
     * Число записей.
     *
     * @return int<0, max> число словарных записей
     */
    #[\Override]
    public function count(): int
    {
        return \count($this->entries);
    }

    /**
     * Путь к файлу данных поставляемого словаря.
     */
    private static function dataPath(string $language, WordClass $wordClass): string
    {
        return \dirname(__DIR__) . '/data/' . $language . '/' . $wordClass->value . '.php';
    }

    /**
     * Построить индекс «слово → карта форм записи».
     *
     * Первый проход — по леммам (приоритет над омонимичными формами),
     * второй — по словоформам каждой записи.
     *
     * @return array<string, array<string, string>>
     */
    private function buildFlatIndex(): array
    {
        $flat = [];

        foreach ($this->entries as $lemma => $entry) {
            $flat[$lemma] = $entry->forms;
        }

        foreach ($this->entries as $entry) {
            foreach ($entry->allForms() as $word) {
                $flat[$word] ??= $entry->forms;
            }
        }

        return $flat;
    }

    /**
     * Построить обратный индекс «словоформа → лемма».
     *
     * Леммы в индекс не входят (ищутся напрямую); при коллизии форм
     * побеждает более ранняя запись словаря.
     *
     * @return array<string, string>
     */
    private function buildFormIndex(): array
    {
        $index = [];

        foreach ($this->entries as $lemma => $entry) {
            foreach ($entry->forms as $form) {
                if (!isset($index[$form]) && !isset($this->entries[$form])) {
                    $index[$form] = $lemma;
                }
            }
        }

        return $index;
    }
}
