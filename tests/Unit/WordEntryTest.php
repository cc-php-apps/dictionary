<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit;

use CloudCastle\Dictionary\Exception\InvalidEntryException;
use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\WordEntry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Словарная запись: инварианты, доступ к формам, полный список форм.
 */
#[CoversClass(WordEntry::class)]
#[CoversClass(InvalidEntryException::class)]
final class WordEntryTest extends TestCase
{
    public function testConstructKeepsData(): void
    {
        $entry = new WordEntry('мать', Gender::Feminine, ['gen:sg' => 'матери'], true);

        self::assertSame('мать', $entry->lemma);
        self::assertSame(Gender::Feminine, $entry->gender);
        self::assertTrue($entry->animate);
        self::assertSame('матери', $entry->form('gen:sg'));
    }

    public function testEmptyLemmaIsRejected(): void
    {
        $this->expectException(InvalidEntryException::class);
        $this->expectExceptionMessage('пустой');

        new WordEntry('', Gender::Common);
    }

    public function testFromArrayDefaults(): void
    {
        $entry = WordEntry::fromArray('word', []);

        self::assertSame('word', $entry->lemma);
        self::assertSame(Gender::Common, $entry->gender);
        self::assertFalse($entry->animate);
        self::assertSame([], $entry->forms);
    }

    public function testFromArrayFull(): void
    {
        $entry = WordEntry::fromArray('друг', [
            'g' => 'm',
            'a' => true,
            'f' => ['nom:pl' => 'друзья'],
        ]);

        self::assertSame(Gender::Masculine, $entry->gender);
        self::assertTrue($entry->animate);
        self::assertSame('друзья', $entry->form('nom:pl'));
    }

    public function testFormReturnsNullForUnknownKey(): void
    {
        $entry = new WordEntry('стол', Gender::Masculine);

        self::assertNull($entry->form('gen:sg'));
        self::assertFalse($entry->hasForm('gen:sg'));
        // конструкторский дефолт: без явного указания слово неодушевлённое
        self::assertFalse($entry->animate);
    }

    public function testHasForm(): void
    {
        $entry = new WordEntry('стол', Gender::Masculine, ['gen:sg' => 'стола']);

        self::assertTrue($entry->hasForm('gen:sg'));
        self::assertFalse($entry->hasForm('dat:sg'));
    }

    public function testAllFormsStartsWithLemmaAndDeduplicates(): void
    {
        $entry = new WordEntry('путь', Gender::Masculine, [
            'nom:sg' => 'путь',
            'gen:sg' => 'пути',
            'dat:sg' => 'пути',
            'nom:pl' => 'пути',
        ]);

        self::assertSame(['путь', 'пути'], $entry->allForms());
    }

    public function testAllFormsIncludesLemmaAbsentFromForms(): void
    {
        // Лемма-инфинитив не входит в словоформы — allForms обязан её добавить.
        $entry = new WordEntry('идти', Gender::Common, [
            'past:m' => 'шёл',
            'past:f' => 'шла',
        ]);

        self::assertSame(['идти', 'шёл', 'шла'], $entry->allForms());
    }
}
