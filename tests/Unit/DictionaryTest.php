<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\Exception\InvalidEntryException;
use CloudCastle\Dictionary\Exception\UnknownDictionaryException;
use CloudCastle\Dictionary\Gender;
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
}
