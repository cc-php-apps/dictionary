<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\Exception\InvalidEntryException;
use CloudCastle\Dictionary\Exception\UnknownDictionaryException;
use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\Plural\Plural;
use CloudCastle\Dictionary\WordClass;
use CloudCastle\Dictionary\WordEntry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Словарь: создание, поиск по лемме и формам, объединение, загрузка поставки.
 */
#[CoversClass(Dictionary::class)]
#[CoversClass(UnknownDictionaryException::class)]
#[CoversClass(InvalidEntryException::class)]
#[CoversClass(Plural::class)]
final class DictionaryTest extends TestCase
{
    public function testFromArrayBuildsEntries(): void
    {
        $dict = Dictionary::fromArray([
            'стол' => ['g' => 'm', 'f' => ['gen:sg' => 'стола']],
        ]);

        self::assertCount(1, $dict);
        self::assertSame(['стол'], $dict->lemmas());
        self::assertSame(Gender::Masculine, $dict->findByLemma('стол')?->gender);
    }

    public function testFromEntriesRejectsDuplicateLemma(): void
    {
        $entry = new WordEntry('стол', Gender::Masculine);

        $this->expectException(InvalidEntryException::class);
        $this->expectExceptionMessage('стол');

        Dictionary::fromEntries([$entry, $entry]);
    }

    public function testFindByLemmaAndByForm(): void
    {
        $dict = Dictionary::fromArray([
            'человек' => ['g' => 'm', 'a' => true, 'f' => ['nom:pl' => 'люди', 'gen:pl' => 'людей']],
        ]);

        self::assertSame('человек', $dict->find('человек')?->lemma);
        self::assertSame('человек', $dict->find('люди')?->lemma);
        self::assertSame('человек', $dict->find('людей')?->lemma);
        self::assertNull($dict->find('стол'));
    }

    public function testFindByLemmaIgnoresForms(): void
    {
        $dict = Dictionary::fromArray([
            'человек' => ['f' => ['nom:pl' => 'люди']],
        ]);

        self::assertNull($dict->findByLemma('люди'));
        self::assertSame('человек', $dict->findByLemma('человек')?->lemma);
    }

    public function testHas(): void
    {
        $dict = Dictionary::fromArray(['путь' => ['f' => ['gen:sg' => 'пути']]]);

        self::assertTrue($dict->has('путь'));
        self::assertTrue($dict->has('пути'));
        self::assertFalse($dict->has('дорога'));
    }

    public function testFormCollidingWithLemmaResolvesToLemmaEntry(): void
    {
        // «Александра» — и женская лемма, и родительный падеж мужской:
        // точное совпадение с леммой приоритетнее обратного индекса.
        $dict = Dictionary::fromArray([
            'Александр' => ['g' => 'm', 'f' => ['gen:sg' => 'Александра']],
            'Александра' => ['g' => 'f', 'f' => ['gen:sg' => 'Александры']],
        ]);

        self::assertSame(Gender::Feminine, $dict->find('Александра')?->gender);
        self::assertSame(Gender::Feminine, $dict->find('Александры')?->gender);
        // и в formOf лемма-точное-совпадение приоритетнее омонимичной формы
        self::assertSame('Александры', $dict->formOf('Александра', 'gen:sg'));
    }

    public function testFormIndexKeepsEarlierEntryOnCollision(): void
    {
        $dict = Dictionary::fromArray([
            'первый' => ['f' => ['x' => 'омоформа']],
            'второй' => ['f' => ['y' => 'омоформа']],
        ]);

        self::assertSame('первый', $dict->find('омоформа')?->lemma);
    }

    public function testFormOfKeepsEarlierEntryOnFormCollision(): void
    {
        $dict = Dictionary::fromArray([
            'первый' => ['f' => ['a' => 'омоформа', 'b' => 'из-первого']],
            'второй' => ['f' => ['c' => 'омоформа', 'd' => 'из-второго']],
        ]);

        // омоформа принадлежит обеим записям — выигрывает более ранняя,
        // и её карта форм не должна перезаписываться поздней записью
        self::assertSame('из-первого', $dict->formOf('омоформа', 'b'));
        self::assertNull($dict->formOf('омоформа', 'd'));
    }

    public function testMergePrefersOtherEntries(): void
    {
        $base = Dictionary::fromArray(['стол' => ['g' => 'm'], 'путь' => ['g' => 'm']]);
        $user = Dictionary::fromArray(['стол' => ['g' => 'f']]);

        $merged = $base->merge($user);

        self::assertCount(2, $merged);
        self::assertSame(Gender::Feminine, $merged->findByLemma('стол')?->gender);
        self::assertSame(Gender::Masculine, $merged->findByLemma('путь')?->gender);
        // исходные словари не изменились
        self::assertSame(Gender::Masculine, $base->findByLemma('стол')?->gender);
    }

    public function testLoadCachesPerProcess(): void
    {
        $first = Dictionary::load('ru', WordClass::Noun);
        $second = Dictionary::load('ru', WordClass::Noun);

        self::assertSame($first, $second);
    }

    public function testLoadCacheKeyDistinguishesLanguageAndClass(): void
    {
        // Ключ кэша строится из языка и класса: повреждение любой части
        // вернуло бы чужой словарь.
        $ruNouns = Dictionary::load('ru', WordClass::Noun);
        $ruVerbs = Dictionary::load('ru', WordClass::Verb);
        $enNouns = Dictionary::load('en', WordClass::Noun);

        self::assertNotSame($ruNouns, $ruVerbs);
        self::assertNotSame($ruNouns, $enNouns);
        self::assertTrue($ruNouns->has('человек'));
        self::assertTrue($ruVerbs->has('быть'));
        self::assertFalse($ruVerbs->has('человек'));
        self::assertTrue($enNouns->has('child'));
        self::assertFalse($enNouns->has('человек'));
    }

    public function testFromEntriesBuildsDictionary(): void
    {
        $dict = Dictionary::fromEntries([
            new WordEntry('стол', Gender::Masculine, ['gen:sg' => 'стола']),
            new WordEntry('мать', Gender::Feminine),
        ]);

        self::assertCount(2, $dict);
        self::assertSame('стол', $dict->find('стола')?->lemma);
    }

    public function testFromArrayAcceptsNumericLemma(): void
    {
        // Числовая лемма '123' коерсится PHP в int-ключ массива —
        // приведение к строке обязано выдержать это.
        $dict = Dictionary::fromArray(['123' => ['g' => 'n']]);

        self::assertTrue($dict->has('123'));
        self::assertSame('123', $dict->findByLemma('123')?->lemma);
    }

    public function testLoadUnknownLanguageThrows(): void
    {
        $this->expectException(UnknownDictionaryException::class);
        $this->expectExceptionMessage('xx/noun');

        Dictionary::load('xx', WordClass::Noun);
    }

    public function testLoadRejectsMalformedLanguageCode(): void
    {
        // не ISO 639 (регистр/длина/символы) — отсечение до обращения к файлам
        $this->expectException(UnknownDictionaryException::class);

        Dictionary::load('RU', WordClass::Noun);
    }

    public function testLoadUnknownClassThrows(): void
    {
        $this->expectException(UnknownDictionaryException::class);

        Dictionary::load('en', WordClass::Surname);
    }

    public function testFormOfShortcut(): void
    {
        $dict = Dictionary::fromArray([
            'человек' => ['g' => 'm', 'f' => ['nom:pl' => 'люди', 'gen:pl' => 'людей']],
        ]);

        // по лемме, по форме и отсутствующие слово/ключ
        self::assertSame('люди', $dict->formOf('человек', 'nom:pl'));
        self::assertSame('людей', $dict->formOf('люди', 'gen:pl'));
        self::assertNull($dict->formOf('человек', 'voc:sg'));
        self::assertNull($dict->formOf('стол', 'nom:pl'));
    }

    public function testAvailableListsShippedDictionaries(): void
    {
        $available = Dictionary::available();

        self::assertContains('ru/noun', $available);
        self::assertContains('ru/name', $available);
        self::assertContains('ru/verb', $available);
        self::assertContains('en/noun', $available);
        self::assertContains('en/verb', $available);
        self::assertContains('de/noun', $available);
        self::assertContains('fr/noun', $available);
        self::assertContains('es/noun', $available);
        // список отсортирован
        $sorted = $available;
        sort($sorted);
        self::assertSame($sorted, $available);
    }

    public function testAvailableExcludesSpellerData(): void
    {
        // data/*/numeral.php — данные спеллера, а не словари словоформ:
        // в перечень доступных словарей они попадать не должны
        foreach (Dictionary::available() as $pair) {
            self::assertStringEndsNotWith('/numeral', $pair);
        }
    }

    public function testLoadAssignsLanguage(): void
    {
        self::assertSame('ru', Dictionary::load('ru', WordClass::Noun)->language);
        self::assertSame('en', Dictionary::load('en', WordClass::Noun)->language);
    }

    public function testFromArrayLanguageIsOptional(): void
    {
        self::assertNull(Dictionary::fromArray([])->language);
        self::assertSame('ru', Dictionary::fromArray([], 'ru')->language);
        self::assertSame('de', Dictionary::fromEntries([], 'de')->language);
    }

    public function testMergeKeepsOwnLanguageOrInheritsOther(): void
    {
        $ru = Dictionary::fromArray([], 'ru');
        $en = Dictionary::fromArray([], 'en');
        $anonymous = Dictionary::fromArray([]);

        self::assertSame('ru', $ru->merge($en)->language);
        self::assertSame('ru', $ru->merge($anonymous)->language);
        self::assertSame('en', $anonymous->merge($en)->language);
        self::assertNull($anonymous->merge($anonymous)->language);
    }

    public function testAgreeSelectsRussianCountForms(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);

        // счётная форма «cnt» приоритетнее gen:pl: «пять человек», не «людей»
        self::assertSame('человек', $dict->agree(1, 'человек'));
        self::assertSame('человека', $dict->agree(2, 'человек'));
        self::assertSame('человека', $dict->agree(23, 'человек'));
        self::assertSame('человек', $dict->agree(5, 'человек'));
        self::assertSame('человек', $dict->agree(11, 'человек'));
        self::assertSame('человек', $dict->agree(111, 'человек'));
        // у записи без cnt — родительный множественного
        self::assertSame('детей', $dict->agree(5, 'ребёнок'));
        self::assertSame('ребёнок', $dict->agree(21, 'ребёнок'));
    }

    public function testAgreeWorksFromAnyForm(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);

        // слово находится по любой форме, не только по лемме
        self::assertSame('людям', $dict->formOf('люди', 'dat:pl'));
        self::assertSame('человека', $dict->agree(2, 'люди'));
    }

    public function testAgreeEnglishPlural(): void
    {
        $dict = Dictionary::load('en', WordClass::Noun);

        self::assertSame('child', $dict->agree(1, 'child'));
        self::assertSame('children', $dict->agree(5, 'child'));
        self::assertSame('children', $dict->agree(0, 'child'));
    }

    public function testAgreeUnknownWordIsNull(): void
    {
        self::assertNull(Dictionary::load('ru', WordClass::Noun)->agree(5, 'абракадабра'));
    }

    public function testAgreeWithoutLanguageIsNull(): void
    {
        $dict = Dictionary::fromArray([
            'слово' => ['f' => ['nom:sg' => 'слово', 'nom:pl' => 'слова']],
        ]);

        self::assertNull($dict->agree(5, 'слово'));
    }

    public function testAgreeMissingFormIsNull(): void
    {
        $dict = Dictionary::fromArray(['слово' => ['g' => 'n']], 'ru');

        self::assertNull($dict->agree(5, 'слово'));
    }

    public function testFindLooseNormalizesCaseAndYo(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);

        self::assertSame('ребёнок', $dict->findLoose('Ребенок')?->lemma);
        self::assertSame('ребёнок', $dict->findLoose('РЕБЁНОК')?->lemma);
        self::assertSame('человек', $dict->findLoose('ЛЮДИ')?->lemma);
        self::assertNull($dict->findLoose('абракадабра'));
    }

    public function testFindLoosePrefersExactMatch(): void
    {
        // точная запись побеждает нормализованную омоформу другой записи
        $dict = Dictionary::fromArray([
            'всё' => ['g' => 'n'],
            'все' => ['g' => 'c'],
        ]);

        self::assertSame('все', $dict->findLoose('все')?->lemma);
        self::assertSame('всё', $dict->findLoose('всё')?->lemma);
        // а нормализация схлопывает регистр к первой подходящей записи
        self::assertSame('всё', $dict->findLoose('ВСЁ')?->lemma);
    }

    public function testIterationYieldsEntriesByLemma(): void
    {
        $dict = Dictionary::fromArray([
            'стол' => ['g' => 'm'],
            'мать' => ['g' => 'f'],
        ]);

        $seen = [];

        foreach ($dict as $lemma => $entry) {
            $seen[$lemma] = $entry->gender;
        }

        self::assertSame(['стол' => Gender::Masculine, 'мать' => Gender::Feminine], $seen);
    }

    public function testToArrayRoundTrip(): void
    {
        $source = [
            'человек' => ['g' => 'm', 'f' => ['nom:pl' => 'люди'], 'a' => true],
            'стол' => ['g' => 'm'],
        ];
        $dict = Dictionary::fromArray($source, 'ru');

        self::assertSame($source, $dict->toArray());
        self::assertSame($source, Dictionary::fromArray($dict->toArray(), 'ru')->toArray());
    }

    public function testJsonSerializeMatchesToArray(): void
    {
        $dict = Dictionary::fromArray(['стол' => ['g' => 'm']]);

        self::assertSame(
            json_encode($dict->toArray(), JSON_THROW_ON_ERROR),
            json_encode($dict, JSON_THROW_ON_ERROR),
        );
    }

    public function testNormalize(): void
    {
        self::assertSame('ребенок', Dictionary::normalize('РебЁнок'));
        self::assertSame('child', Dictionary::normalize('CHILD'));
    }
}
