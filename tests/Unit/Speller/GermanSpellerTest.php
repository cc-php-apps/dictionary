<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit\Speller;

use CloudCastle\Dictionary\Speller\AbstractSpeller;
use CloudCastle\Dictionary\Speller\GermanSpeller;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Немецкие числительные: слитная склейка, «eins»/«ein»/«eine»,
 * нерегулярные десятки, раздельные разряды длинной шкалы.
 */
#[CoversClass(GermanSpeller::class)]
#[CoversClass(AbstractSpeller::class)]
#[CoversClass(NumberSpeller::class)]
final class GermanSpellerTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function provideCardinals(): iterable
    {
        yield 'null' => [0, 'null'];

        yield 'eins' => [1, 'eins'];

        yield 'zehn' => [10, 'zehn'];

        yield 'elf' => [11, 'elf'];

        yield 'sechzehn' => [16, 'sechzehn'];

        yield 'siebzehn' => [17, 'siebzehn'];

        yield 'zwanzig' => [20, 'zwanzig'];

        yield 'einundzwanzig' => [21, 'einundzwanzig'];

        yield 'dreißig' => [30, 'dreißig'];

        yield 'sechzig' => [60, 'sechzig'];

        yield 'siebzig' => [70, 'siebzig'];

        yield 'hundert' => [100, 'einhundert'];

        yield 'hunderteins' => [101, 'einhunderteins'];

        yield 'hundertzehn' => [110, 'einhundertzehn'];

        yield 'achthunderteinundneunzig' => [891, 'achthunderteinundneunzig'];

        yield 'neunhundertneunundneunzig' => [999, 'neunhundertneunundneunzig'];

        yield 'tausend' => [1000, 'eintausend'];

        yield 'tausendeins' => [1001, 'eintausendeins'];

        yield 'einundzwanzigtausend' => [21000, 'einundzwanzigtausend'];

        yield 'составная склейка' => [123456, 'einhundertdreiundzwanzigtausendvierhundertsechsundfünfzig'];

        yield 'eine Million' => [1000000, 'eine Million'];

        yield 'zwei Millionen eins' => [2000001, 'zwei Millionen eins'];

        yield 'Million und Tausend' => [1001000, 'eine Million eintausend'];

        yield 'eine Milliarde' => [1000000000, 'eine Milliarde'];

        yield 'neun разрядов' => [123456789, 'einhundertdreiundzwanzig Millionen '
            . 'vierhundertsechsundfünfzigtausendsiebenhundertneunundachtzig'];

        yield 'negativ' => [-42, 'minus zweiundvierzig'];

        yield 'int max' => [PHP_INT_MAX, 'neun Trillionen zweihundertdreiundzwanzig Billiarden '
            . 'dreihundertzweiundsiebzig Billionen sechsunddreißig Milliarden '
            . 'achthundertvierundfünfzig Millionen '
            . 'siebenhundertfünfundsiebzigtausendachthundertsieben'];

        yield 'int min' => [PHP_INT_MIN, 'minus neun Trillionen zweihundertdreiundzwanzig Billiarden '
            . 'dreihundertzweiundsiebzig Billionen sechsunddreißig Milliarden '
            . 'achthundertvierundfünfzig Millionen '
            . 'siebenhundertfünfundsiebzigtausendachthundertacht'];
    }

    #[DataProvider('provideCardinals')]
    public function testSpell(int $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('de')->spell($number));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDecimals(): iterable
    {
        yield 'pi' => ['3.14', 'drei Komma eins vier'];

        yield 'einsen по цифрам' => ['1.11', 'eins Komma eins eins'];

        yield 'нули по цифрам' => ['-0.05', 'minus null Komma null fünf'];
    }

    #[DataProvider('provideDecimals')]
    public function testSpellDecimal(string $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('de')->spellDecimal($number));
    }
}
