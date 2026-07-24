<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit\Plural;

use CloudCastle\Dictionary\Plural\Plural;
use CloudCastle\Dictionary\Plural\PluralCategory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Правила множественного числа CLDR: категории и ключи форм по языкам.
 */
#[CoversClass(Plural::class)]
#[CoversClass(PluralCategory::class)]
final class PluralTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int, PluralCategory}>
     */
    public static function provideCategories(): iterable
    {
        yield 'ru 1 → one' => ['ru', 1, PluralCategory::One];

        yield 'ru 21 → one' => ['ru', 21, PluralCategory::One];

        yield 'ru 101 → one' => ['ru', 101, PluralCategory::One];

        yield 'ru 2 → few' => ['ru', 2, PluralCategory::Few];

        yield 'ru 4 → few' => ['ru', 4, PluralCategory::Few];

        yield 'ru 22 → few' => ['ru', 22, PluralCategory::Few];

        yield 'ru 0 → many' => ['ru', 0, PluralCategory::Many];

        yield 'ru 5 → many' => ['ru', 5, PluralCategory::Many];

        yield 'ru 11 → many' => ['ru', 11, PluralCategory::Many];

        yield 'ru 12 → many' => ['ru', 12, PluralCategory::Many];

        yield 'ru 14 → many' => ['ru', 14, PluralCategory::Many];

        yield 'ru 15 → many' => ['ru', 15, PluralCategory::Many];

        yield 'ru 111 → many' => ['ru', 111, PluralCategory::Many];

        yield 'ru 114 → many' => ['ru', 114, PluralCategory::Many];

        yield 'ru -21 → one (знак не влияет)' => ['ru', -21, PluralCategory::One];

        yield 'ru -3 → few' => ['ru', -3, PluralCategory::Few];

        yield 'ru int min → many' => ['ru', PHP_INT_MIN, PluralCategory::Many];

        yield 'en 1 → one' => ['en', 1, PluralCategory::One];

        yield 'en -1 → one' => ['en', -1, PluralCategory::One];

        yield 'en 0 → other' => ['en', 0, PluralCategory::Other];

        yield 'en 2 → other' => ['en', 2, PluralCategory::Other];

        yield 'de 1 → one' => ['de', 1, PluralCategory::One];

        yield 'de 21 → other' => ['de', 21, PluralCategory::Other];

        yield 'es 1 → one' => ['es', 1, PluralCategory::One];

        yield 'es 0 → other' => ['es', 0, PluralCategory::Other];

        yield 'fr 0 → one' => ['fr', 0, PluralCategory::One];

        yield 'fr 1 → one' => ['fr', 1, PluralCategory::One];

        yield 'fr -1 → one' => ['fr', -1, PluralCategory::One];

        yield 'fr 2 → other' => ['fr', 2, PluralCategory::Other];
    }

    #[DataProvider('provideCategories')]
    public function testCategoryOf(string $language, int $number, PluralCategory $expected): void
    {
        self::assertSame($expected, Plural::categoryOf($language, $number));
    }

    public function testCategoryOfUnknownLanguageIsNull(): void
    {
        self::assertNull(Plural::categoryOf('xx', 1));
    }

    /**
     * @return iterable<string, array{string, int, list<string>}>
     */
    public static function provideFormKeys(): iterable
    {
        yield 'ru one' => ['ru', 1, ['nom:sg']];

        yield 'ru few' => ['ru', 3, ['gen:sg']];

        yield 'ru many: счётная форма приоритетнее' => ['ru', 5, ['cnt', 'gen:pl']];

        yield 'en one' => ['en', 1, ['nom:sg']];

        yield 'en other' => ['en', 5, ['nom:pl']];

        yield 'fr one при нуле' => ['fr', 0, ['nom:sg']];

        yield 'неизвестный язык — пусто' => ['xx', 1, []];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideFormKeys')]
    public function testFormKeys(string $language, int $number, array $expected): void
    {
        self::assertSame($expected, Plural::formKeys($language, $number));
    }

    public function testLanguagesListsSupported(): void
    {
        self::assertSame(['de', 'en', 'es', 'fr', 'ru'], Plural::languages());
    }
}
