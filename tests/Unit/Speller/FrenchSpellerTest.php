<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit\Speller;

use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\Speller\AbstractSpeller;
use CloudCastle\Dictionary\Speller\FrenchSpeller;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Французские числительные: двадцатеричные 70/80/90, «et un»,
 * согласование «vingts»/«cents», неизменяемое mille.
 */
#[CoversClass(FrenchSpeller::class)]
#[CoversClass(AbstractSpeller::class)]
#[CoversClass(NumberSpeller::class)]
final class FrenchSpellerTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function provideCardinals(): iterable
    {
        yield 'zéro' => [0, 'zéro'];

        yield 'un' => [1, 'un'];

        yield 'dix' => [10, 'dix'];

        yield 'seize' => [16, 'seize'];

        yield 'dix-sept' => [17, 'dix-sept'];

        yield 'vingt' => [20, 'vingt'];

        yield 'vingt et un' => [21, 'vingt et un'];

        yield 'vingt-deux' => [22, 'vingt-deux'];

        yield 'soixante et un' => [61, 'soixante et un'];

        yield 'soixante-dix' => [70, 'soixante-dix'];

        yield 'soixante et onze' => [71, 'soixante et onze'];

        yield 'soixante-douze' => [72, 'soixante-douze'];

        yield 'soixante-dix-neuf' => [79, 'soixante-dix-neuf'];

        yield 'quatre-vingts' => [80, 'quatre-vingts'];

        yield 'quatre-vingt-un' => [81, 'quatre-vingt-un'];

        yield 'quatre-vingt-dix' => [90, 'quatre-vingt-dix'];

        yield 'quatre-vingt-onze' => [91, 'quatre-vingt-onze'];

        yield 'quatre-vingt-dix-neuf' => [99, 'quatre-vingt-dix-neuf'];

        yield 'cent' => [100, 'cent'];

        yield 'cent un' => [101, 'cent un'];

        yield 'cent dix' => [110, 'cent dix'];

        yield 'deux cents' => [200, 'deux cents'];

        yield 'deux cent un' => [201, 'deux cent un'];

        yield 'cent quatre-vingts' => [180, 'cent quatre-vingts'];

        yield 'mille' => [1000, 'mille'];

        yield 'mille un' => [1001, 'mille un'];

        yield 'deux mille' => [2000, 'deux mille'];

        yield 'vingt et un mille' => [21000, 'vingt et un mille'];

        yield 'deux cent mille sans s' => [200000, 'deux cent mille'];

        yield 'quatre-vingt mille sans s' => [80000, 'quatre-vingt mille'];

        yield 'composé' => [123456, 'cent vingt-trois mille quatre cent cinquante-six'];

        yield 'un million' => [1000000, 'un million'];

        yield 'deux millions un' => [2000001, 'deux millions un'];

        yield 'quatre-vingts millions avec s' => [80000000, 'quatre-vingts millions'];

        yield 'deux cents millions avec s' => [200000000, 'deux cents millions'];

        yield 'un million quatre-vingts' => [1000080, 'un million quatre-vingts'];

        yield 'un milliard' => [1000000000, 'un milliard'];

        yield 'neuf chiffres' => [123456789, 'cent vingt-trois millions quatre cent cinquante-six mille sept cent '
            . 'quatre-vingt-neuf'];

        yield 'négatif' => [-42, 'moins quarante-deux'];

        yield 'int max' => [PHP_INT_MAX, 'neuf trillions deux cent vingt-trois billiards trois cent soixante-douze '
            . 'billions trente-six milliards huit cent cinquante-quatre millions sept '
            . 'cent soixante-quinze mille huit cent sept'];

        yield 'int min' => [PHP_INT_MIN, 'moins neuf trillions deux cent vingt-trois billiards trois cent '
            . 'soixante-douze billions trente-six milliards huit cent cinquante-quatre '
            . 'millions sept cent soixante-quinze mille huit cent huit'];
    }

    #[DataProvider('provideCardinals')]
    public function testSpell(int $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('fr')->spell($number));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function provideFeminine(): iterable
    {
        yield 'une' => [1, 'une'];

        yield 'vingt et une' => [21, 'vingt et une'];

        yield 'quatre-vingt-une' => [81, 'quatre-vingt-une'];

        yield 'род только в конце числа' => [1001, 'mille une'];

        yield 'у тысячных групп род не меняется' => [21000, 'vingt et un mille'];
    }

    #[DataProvider('provideFeminine')]
    public function testSpellFeminine(int $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('fr')->spell($number, Gender::Feminine));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDecimals(): iterable
    {
        yield 'pi числом' => ['3,14', 'trois virgule quatorze'];

        yield 'ведущий ноль дроби' => ['3.05', 'trois virgule zéro cinq'];

        yield 'вся дробь нули' => ['1.00', 'un virgule zéro zéro'];

        yield 'отрицательное' => ['-2.5', 'moins deux virgule cinq'];
    }

    #[DataProvider('provideDecimals')]
    public function testSpellDecimal(string $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('fr')->spellDecimal($number));
    }
}
