<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit\Speller;

use CloudCastle\Dictionary\Exception\UnsupportedNumberException;
use CloudCastle\Dictionary\Speller\AbstractSpeller;
use CloudCastle\Dictionary\Speller\EnglishSpeller;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Английские числительные: короткая шкала, дефисы, дробная часть по цифрам.
 */
#[CoversClass(EnglishSpeller::class)]
#[CoversClass(AbstractSpeller::class)]
#[CoversClass(NumberSpeller::class)]
#[CoversClass(UnsupportedNumberException::class)]
final class EnglishSpellerTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function provideCardinals(): iterable
    {
        yield 'zero' => [0, 'zero'];

        yield 'one' => [1, 'one'];

        yield 'ten' => [10, 'ten'];

        yield 'eleven' => [11, 'eleven'];

        yield 'twenty' => [20, 'twenty'];

        yield 'twenty-one' => [21, 'twenty-one'];

        yield 'ninety-nine' => [99, 'ninety-nine'];

        yield 'hundred' => [100, 'one hundred'];

        yield 'hundred one' => [101, 'one hundred one'];

        yield 'hundred ten' => [110, 'one hundred ten'];

        yield 'thousand' => [1000, 'one thousand'];

        yield 'thousand one' => [1001, 'one thousand one'];

        yield 'twenty-one thousand' => [21000, 'twenty-one thousand'];

        yield 'composite' => [123456, 'one hundred twenty-three thousand four hundred fifty-six'];

        yield 'million' => [1000000, 'one million'];

        yield 'two million one' => [2000001, 'two million one'];

        yield 'billion' => [1000000000, 'one billion'];

        yield 'nine digits' => [123456789, 'one hundred twenty-three million four hundred fifty-six thousand seven '
            . 'hundred eighty-nine'];

        yield 'negative' => [-42, 'minus forty-two'];

        yield 'int max' => [PHP_INT_MAX, 'nine quintillion two hundred twenty-three quadrillion three hundred '
            . 'seventy-two trillion thirty-six billion eight hundred fifty-four million '
            . 'seven hundred seventy-five thousand eight hundred seven'];

        yield 'int min' => [PHP_INT_MIN, 'minus nine quintillion two hundred twenty-three quadrillion three '
            . 'hundred seventy-two trillion thirty-six billion eight hundred fifty-four '
            . 'million seven hundred seventy-five thousand eight hundred eight'];
    }

    #[DataProvider('provideCardinals')]
    public function testSpell(int $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('en')->spell($number));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDecimals(): iterable
    {
        yield 'pi' => ['3.14', 'three point one four'];

        yield 'comma separator' => ['3,14', 'three point one four'];

        yield 'zero fraction digitwise' => ['-0.05', 'minus zero point zero five'];

        yield 'long fraction' => ['0.123456789', 'zero point one two three four five six seven eight nine'];

        yield 'ones in fraction' => ['2.11', 'two point one one'];
    }

    #[DataProvider('provideDecimals')]
    public function testSpellDecimal(string $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('en')->spellDecimal($number));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideMalformed(): iterable
    {
        yield 'пусто' => [''];

        yield 'текст' => ['abc'];

        yield 'без дробной' => ['42'];

        yield 'две точки' => ['1.2.3'];

        yield 'экспонента' => ['1e5'];

        yield 'пробелы' => [' 1.5'];

        yield 'знак в середине' => ['1-2.5'];

        yield 'переполнение целой части' => ['99999999999999999999.5'];
    }

    #[DataProvider('provideMalformed')]
    public function testSpellDecimalRejectsMalformed(string $number): void
    {
        $this->expectException(UnsupportedNumberException::class);

        NumberSpeller::for('en')->spellDecimal($number);
    }
}
