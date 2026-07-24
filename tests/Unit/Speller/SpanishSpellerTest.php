<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit\Speller;

use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\Speller\AbstractSpeller;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use CloudCastle\Dictionary\Speller\SpanishSpeller;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Испанские числительные: слитные 16–29, «y», cien/ciento, нерегулярные
 * сотни, апокопа, длинная шкала с «mil millones».
 */
#[CoversClass(SpanishSpeller::class)]
#[CoversClass(AbstractSpeller::class)]
#[CoversClass(NumberSpeller::class)]
final class SpanishSpellerTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function provideCardinals(): iterable
    {
        yield 'cero' => [0, 'cero'];

        yield 'uno' => [1, 'uno'];

        yield 'diez' => [10, 'diez'];

        yield 'quince' => [15, 'quince'];

        yield 'dieciséis' => [16, 'dieciséis'];

        yield 'veinte' => [20, 'veinte'];

        yield 'veintiuno' => [21, 'veintiuno'];

        yield 'veintidós' => [22, 'veintidós'];

        yield 'veintinueve' => [29, 'veintinueve'];

        yield 'treinta' => [30, 'treinta'];

        yield 'treinta y uno' => [31, 'treinta y uno'];

        yield 'noventa y nueve' => [99, 'noventa y nueve'];

        yield 'cien' => [100, 'cien'];

        yield 'ciento uno' => [101, 'ciento uno'];

        yield 'ciento dieciséis' => [116, 'ciento dieciséis'];

        yield 'ciento veintiuno' => [121, 'ciento veintiuno'];

        yield 'doscientos' => [200, 'doscientos'];

        yield 'quinientos' => [500, 'quinientos'];

        yield 'setecientos' => [700, 'setecientos'];

        yield 'novecientos' => [900, 'novecientos'];

        yield 'mil' => [1000, 'mil'];

        yield 'mil uno' => [1001, 'mil uno'];

        yield 'dos mil' => [2000, 'dos mil'];

        yield 'veintiún mil' => [21000, 'veintiún mil'];

        yield 'treinta y un mil' => [31000, 'treinta y un mil'];

        yield 'cien mil' => [100000, 'cien mil'];

        yield 'ciento un mil' => [101000, 'ciento un mil'];

        yield 'compuesto' => [123456, 'ciento veintitrés mil cuatrocientos cincuenta y seis'];

        yield 'un millón' => [1000000, 'un millón'];

        yield 'dos millones uno' => [2000001, 'dos millones uno'];

        yield 'veintiún millones' => [21000000, 'veintiún millones'];

        yield 'cien millones' => [100000000, 'cien millones'];

        yield 'mil millones' => [1000000000, 'mil millones'];

        yield 'dos mil millones' => [2000000000, 'dos mil millones'];

        yield 'un billón' => [1000000000000, 'un billón'];

        yield 'un billón uno (нулевая группа в середине)' => [1000000000001, 'un billón uno'];

        yield 'nueve cifras' => [123456789, 'ciento veintitrés millones cuatrocientos cincuenta y seis mil '
            . 'setecientos ochenta y nueve'];

        yield 'negativo' => [-42, 'menos cuarenta y dos'];

        yield 'int max' => [PHP_INT_MAX, 'nueve trillones doscientos veintitrés mil trescientos setenta y dos '
            . 'billones treinta y seis mil ochocientos cincuenta y cuatro millones '
            . 'setecientos setenta y cinco mil ochocientos siete'];

        yield 'int min' => [PHP_INT_MIN, 'menos nueve trillones doscientos veintitrés mil trescientos setenta y '
            . 'dos billones treinta y seis mil ochocientos cincuenta y cuatro millones '
            . 'setecientos setenta y cinco mil ochocientos ocho'];
    }

    #[DataProvider('provideCardinals')]
    public function testSpell(int $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('es')->spell($number));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function provideFeminine(): iterable
    {
        yield 'una' => [1, 'una'];

        yield 'veintiuna' => [21, 'veintiuna'];

        yield 'treinta y una' => [31, 'treinta y una'];

        yield 'doscientas' => [200, 'doscientas'];

        yield 'quinientas veintiuna' => [521, 'quinientas veintiuna'];

        yield 'сотни тысяч тоже женские' => [200000, 'doscientas mil'];
    }

    #[DataProvider('provideFeminine')]
    public function testSpellFeminine(int $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('es')->spell($number, Gender::Feminine));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDecimals(): iterable
    {
        yield 'pi числом' => ['3,14', 'tres coma catorce'];

        yield 'ведущий ноль дроби' => ['3.05', 'tres coma cero cinco'];

        yield 'вся дробь нули' => ['1.00', 'uno coma cero cero'];

        yield 'отрицательное' => ['-2.5', 'menos dos coma cinco'];
    }

    #[DataProvider('provideDecimals')]
    public function testSpellDecimal(string $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('es')->spellDecimal($number));
    }
}
