<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit\Speller;

use CloudCastle\Dictionary\Exception\UnknownDictionaryException;
use CloudCastle\Dictionary\Speller\EnglishSpeller;
use CloudCastle\Dictionary\Speller\FrenchSpeller;
use CloudCastle\Dictionary\Speller\GermanSpeller;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use CloudCastle\Dictionary\Speller\RussianSpeller;
use CloudCastle\Dictionary\Speller\SpanishSpeller;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Фабрика спеллеров: кэш на процесс, список языков, неизвестные языки.
 */
#[CoversClass(NumberSpeller::class)]
final class NumberSpellerTest extends TestCase
{
    public function testForCachesPerProcess(): void
    {
        $first = NumberSpeller::for('ru');
        $second = NumberSpeller::for('ru');

        self::assertSame($first, $second);
        self::assertInstanceOf(RussianSpeller::class, $first);
    }

    public function testForDistinguishesLanguages(): void
    {
        self::assertNotSame(NumberSpeller::for('ru'), NumberSpeller::for('en'));
    }

    public function testAvailableListsSupportedLanguages(): void
    {
        self::assertSame(['de', 'en', 'es', 'fr', 'ru'], NumberSpeller::available());
    }

    public function testEveryAvailableLanguageLoadsDedicatedSpeller(): void
    {
        $expected = [
            'de' => GermanSpeller::class,
            'en' => EnglishSpeller::class,
            'es' => SpanishSpeller::class,
            'fr' => FrenchSpeller::class,
            'ru' => RussianSpeller::class,
        ];

        foreach (NumberSpeller::available() as $language) {
            self::assertInstanceOf($expected[$language], NumberSpeller::for($language));
        }
    }

    public function testUnknownLanguageThrows(): void
    {
        $this->expectException(UnknownDictionaryException::class);
        $this->expectExceptionMessage('xx/numeral');

        NumberSpeller::for('xx');
    }
}
