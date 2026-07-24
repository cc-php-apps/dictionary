<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary;

use ArrayIterator;
use CloudCastle\Dictionary\Exception\InvalidEntryException;
use CloudCastle\Dictionary\Exception\UnknownDictionaryException;
use CloudCastle\Dictionary\Plural\Plural;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use Traversable;

/**
 * Словарь словоформ: поиск по лемме и любой форме со словарной точностью.
 *
 * Поставляемые словари загружаются лениво из PHP-файлов `data/` (дружелюбно
 * к opcache) и кэшируются на процесс. Пользовательские словари создаются
 * из записей ({@see fromEntries()}) или компактных данных ({@see fromArray()})
 * и объединяются с поставляемыми ({@see merge()}) — пользовательские записи
 * имеют приоритет.
 *
 * @implements IteratorAggregate<string, WordEntry>
 */
final class Dictionary implements Countable, IteratorAggregate, JsonSerializable
{
    /**
     * Кэш загруженных поставляемых словарей на процесс: язык → класс → словарь.
     *
     * @var array<string, array<string, self>>
     */
    private static array $loaded = [];

    /**
     * Обратный индекс «форма → лемма»; строится лениво при первом поиске.
     *
     * @var array<string, string>|null
     */
    private ?array $formIndex = null;

    /**
     * Индекс «нормализованное слово → лемма» для {@see findLoose()};
     * строится лениво при первом толерантном поиске.
     *
     * @var array<string, string>|null
     */
    private ?array $looseIndex = null;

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
     * @param ?string $language код языка словаря («ru», …) либо null
     */
    private function __construct(
        private readonly array $entries,
        public readonly ?string $language = null,
    ) {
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

        $class = $wordClass->value;

        if (isset(self::$loaded[$language][$class])) {
            return self::$loaded[$language][$class];
        }

        $path = self::dataPath($language, $wordClass);

        if (!is_file($path)) {
            throw UnknownDictionaryException::missing($language, $class);
        }

        /** @var array<string, array{g?: string, f?: array<string, string>, a?: bool}> $raw */
        $raw = require $path;

        return self::$loaded[$language][$class] = self::fromArray($raw, $language);
    }

    /**
     * Пары «язык/класс» словарей, входящих в поставку пакета.
     *
     * Файлы данных других подсистем (числительные спеллера) не включаются:
     * учитываются только классы слов {@see WordClass}.
     *
     * @return list<string> например `['en/noun', 'ru/name', 'ru/noun', …]`
     */
    public static function available(): array
    {
        $found = glob(\dirname(__DIR__) . '/data/*/*.php');

        if (!is_array($found)) {
            return [];
        }

        $pairs = [];

        // glob без GLOB_NOSORT возвращает пути отсортированными —
        // дополнительная сортировка не нужна
        foreach ($found as $path) {
            $class = basename($path, '.php');

            if (WordClass::tryFrom($class) instanceof WordClass) {
                $pairs[] = basename(\dirname($path)) . '/' . $class;
            }
        }

        return $pairs;
    }

    /**
     * Словарь из компактных данных: `лемма => [g, f, a]`.
     *
     * Числовые леммы («007») PHP хранит int-ключами — приводятся к строке.
     *
     * @param array<array-key, array{g?: string, f?: array<string, string>, a?: bool}> $data компактные записи
     * @param ?string $language код языка словаря для согласования с числом ({@see agree()})
     */
    public static function fromArray(array $data, ?string $language = null): self
    {
        $entries = [];

        foreach ($data as $lemma => $item) {
            $lemma = (string) $lemma;
            $entries[$lemma] = WordEntry::fromArray($lemma, $item);
        }

        return new self($entries, $language);
    }

    /**
     * Словарь из готовых записей.
     *
     * @param list<WordEntry> $entries записи (леммы не должны повторяться)
     * @param ?string $language код языка словаря для согласования с числом ({@see agree()})
     *
     * @throws InvalidEntryException при дубликате леммы
     */
    public static function fromEntries(array $entries, ?string $language = null): self
    {
        $byLemma = [];

        foreach ($entries as $entry) {
            if (isset($byLemma[$entry->lemma])) {
                throw InvalidEntryException::duplicateLemma($entry->lemma);
            }

            $byLemma[$entry->lemma] = $entry;
        }

        return new self($byLemma, $language);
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
     * Толерантный поиск: без учёта регистра и с отождествлением «ё» и «е».
     *
     * Сначала точное совпадение ({@see find()}), затем поиск по
     * нормализованному индексу: `findLoose('Ребенок')` → запись «ребёнок».
     * Индекс строится лениво при первом обращении.
     *
     * @param string $word лемма или словоформа в любом регистре, «е» вместо «ё» допустимо
     *
     * @return ?WordEntry запись словаря либо null, если слова нет
     */
    public function findLoose(string $word): ?WordEntry
    {
        $exact = $this->find($word);

        if ($exact instanceof WordEntry) {
            return $exact;
        }

        $index = $this->looseIndex ??= $this->buildLooseIndex();
        $lemma = $index[self::normalize($word)] ?? null;

        return $lemma === null ? null : $this->entries[$lemma];
    }

    /**
     * Словоформа, согласованная с количеством: `agree(5, 'яблоко')` → «яблок».
     *
     * Категория количества определяется правилами CLDR языка словаря
     * ({@see Plural}); слово ищется по лемме или любой форме. Для русской
     * категории Many счётная форма «cnt» приоритетнее «gen:pl»
     * («пять человек», не «пять людей»).
     *
     * @param int $number количество
     * @param string $word лемма или любая словоформа
     *
     * @return ?string согласованная форма либо null, если слова нет,
     *                 нужная форма не зафиксирована или язык словаря не задан
     */
    public function agree(int $number, string $word): ?string
    {
        if ($this->language === null) {
            return null;
        }

        $entry = $this->find($word);

        if (!$entry instanceof WordEntry) {
            return null;
        }

        foreach (Plural::formKeys($this->language, $number) as $key) {
            $form = $entry->form($key);

            if ($form !== null) {
                return $form;
            }
        }

        return null;
    }

    /**
     * Новый словарь: записи текущего плюс записи `$other`.
     *
     * При совпадении лемм запись `$other` замещает текущую — так
     * пользовательский словарь уточняет поставляемый. Язык результата —
     * язык текущего словаря либо, если он не задан, язык `$other`.
     *
     * @param self $other словарь, записи которого имеют приоритет
     */
    public function merge(self $other): self
    {
        return new self([...$this->entries, ...$other->entries], $this->language ?? $other->language);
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
     * Итерация записей словаря: лемма → запись.
     *
     * @return Traversable<string, WordEntry> записи по леммам
     */
    #[\Override]
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->entries);
    }

    /**
     * Компактный экспорт словаря: обратная операция {@see fromArray()}.
     *
     * Пустые разделы опускаются: `g` присутствует всегда, `f` — при наличии
     * форм, `a` — только для одушевлённых. Круговая совместимость:
     * `fromArray(toArray())` эквивалентен исходному словарю.
     *
     * @return array<string, array{g: string, f?: array<string, string>, a?: bool}> компактные записи по леммам
     */
    public function toArray(): array
    {
        $data = [];

        foreach ($this->entries as $lemma => $entry) {
            $data[$lemma] = $entry->toArray();
        }

        return $data;
    }

    /**
     * JSON-представление словаря — компактные данные {@see toArray()}.
     *
     * @return array<string, array{g: string, f?: array<string, string>, a?: bool}> компактные записи по леммам
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Нормализация слова для толерантного поиска: нижний регистр, «ё» → «е».
     *
     * @param string $word слово в любом регистре
     *
     * @return string нормализованное слово
     */
    public static function normalize(string $word): string
    {
        return str_replace('ё', 'е', mb_strtolower($word));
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

    /**
     * Построить индекс «нормализованное слово → лемма» для толерантного поиска.
     *
     * Нормализуются и леммы, и словоформы; при коллизии побеждает
     * более ранняя запись словаря.
     *
     * @return array<string, string>
     */
    private function buildLooseIndex(): array
    {
        $index = [];

        foreach ($this->entries as $lemma => $entry) {
            foreach ($entry->allForms() as $form) {
                $index[self::normalize($form)] ??= $lemma;
            }
        }

        return $index;
    }
}
