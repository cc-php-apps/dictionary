<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit\Speller;

use CloudCastle\Dictionary\Exception\UnsupportedNumberException;
use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\Speller\AbstractSpeller;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use CloudCastle\Dictionary\Speller\RussianSpeller;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Русские числительные: род, счётные формы разрядов, дроби, весь диапазон int.
 */
#[CoversClass(RussianSpeller::class)]
#[CoversClass(AbstractSpeller::class)]
#[CoversClass(NumberSpeller::class)]
#[CoversClass(UnsupportedNumberException::class)]
final class RussianSpellerTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function provideCardinals(): iterable
    {
        yield 'ноль' => [0, 'ноль'];

        yield 'единица' => [1, 'один'];

        yield 'десять' => [10, 'десять'];

        yield 'одиннадцать' => [11, 'одиннадцать'];

        yield 'девятнадцать' => [19, 'девятнадцать'];

        yield 'двадцать' => [20, 'двадцать'];

        yield 'двадцать один' => [21, 'двадцать один'];

        yield 'сорок два' => [42, 'сорок два'];

        yield 'сто' => [100, 'сто'];

        yield 'сто один' => [101, 'сто один'];

        yield 'сто десять' => [110, 'сто десять'];

        yield 'сто пятнадцать' => [115, 'сто пятнадцать'];

        yield 'двести' => [200, 'двести'];

        yield 'восемьсот девяносто один' => [891, 'восемьсот девяносто один'];

        yield 'девятьсот девяносто девять' => [999, 'девятьсот девяносто девять'];

        yield 'тысяча' => [1000, 'одна тысяча'];

        yield 'тысяча один' => [1001, 'одна тысяча один'];

        yield 'две тысячи' => [2000, 'две тысячи'];

        yield 'пять тысяч' => [5000, 'пять тысяч'];

        yield 'одиннадцать тысяч' => [11000, 'одиннадцать тысяч'];

        yield 'четырнадцать тысяч' => [14000, 'четырнадцать тысяч'];

        yield 'сто четырнадцать тысяч' => [114000, 'сто четырнадцать тысяч'];

        yield 'сто одиннадцать тысяч' => [111000, 'сто одиннадцать тысяч'];

        yield 'сто девяносто девять тысяч' => [199000, 'сто девяносто девять тысяч'];

        yield 'двадцать одна тысяча' => [21000, 'двадцать одна тысяча'];

        yield 'сто тысяч' => [100000, 'сто тысяч'];

        yield 'составное' => [123456, 'сто двадцать три тысячи четыреста пятьдесят шесть'];

        yield 'миллион' => [1000000, 'один миллион'];

        yield 'два миллиона один' => [2000001, 'два миллиона один'];

        yield 'миллиард' => [1000000000, 'один миллиард'];

        yield 'девять разрядов' => [123456789, 'сто двадцать три миллиона четыреста пятьдесят шесть тысяч семьсот '
            . 'восемьдесят девять'];

        yield 'минус' => [-42, 'минус сорок два'];

        yield 'int max' => [PHP_INT_MAX, 'девять квинтиллионов двести двадцать три квадриллиона триста семьдесят '
            . 'два триллиона тридцать шесть миллиардов восемьсот пятьдесят четыре '
            . 'миллиона семьсот семьдесят пять тысяч восемьсот семь'];

        yield 'int min' => [PHP_INT_MIN, 'минус девять квинтиллионов двести двадцать три квадриллиона триста '
            . 'семьдесят два триллиона тридцать шесть миллиардов восемьсот пятьдесят '
            . 'четыре миллиона семьсот семьдесят пять тысяч восемьсот восемь'];
    }

    #[DataProvider('provideCardinals')]
    public function testSpell(int $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('ru')->spell($number));
    }

    /**
     * @return iterable<string, array{int, Gender, string}>
     */
    public static function provideGenderedCardinals(): iterable
    {
        yield 'одна (ж)' => [1, Gender::Feminine, 'одна'];

        yield 'одно (с)' => [1, Gender::Neuter, 'одно'];

        yield 'две (ж)' => [2, Gender::Feminine, 'две'];

        yield 'два (с — совпадает с м)' => [2, Gender::Neuter, 'два'];

        yield 'три (ж — общая форма)' => [3, Gender::Feminine, 'три'];

        yield 'двадцать одна (ж)' => [21, Gender::Feminine, 'двадцать одна'];

        yield 'род только у младшей тройки' => [1001, Gender::Feminine, 'одна тысяча одна'];
    }

    #[DataProvider('provideGenderedCardinals')]
    public function testSpellWithGender(int $number, Gender $gender, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('ru')->spell($number, $gender));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDecimals(): iterable
    {
        yield 'пи' => ['3.14', 'три целых четырнадцать сотых'];

        yield 'запятая-разделитель' => ['3,14', 'три целых четырнадцать сотых'];

        yield 'одна десятая' => ['2.1', 'две целых одна десятая'];

        yield 'одна целая' => ['1.5', 'одна целая пять десятых'];

        yield 'минус с нулём' => ['-0.05', 'минус ноль целых пять сотых'];

        yield 'тысячные' => ['0.125', 'ноль целых сто двадцать пять тысячных'];

        yield 'миллионные' => ['1.000001', 'одна целая одна миллионная'];

        yield 'ведущие нули целой' => ['007.5', 'семь целых пять десятых'];

        yield 'нулевая дробь' => ['5.0', 'пять целых ноль десятых'];

        yield 'двадцать одна сотая' => ['21.21', 'двадцать одна целая двадцать одна сотая'];
    }

    #[DataProvider('provideDecimals')]
    public function testSpellDecimal(string $number, string $expected): void
    {
        self::assertSame($expected, NumberSpeller::for('ru')->spellDecimal($number));
    }

    public function testSpellDecimalRejectsTooLongFraction(): void
    {
        $this->expectException(UnsupportedNumberException::class);
        $this->expectExceptionMessage('«1.1234567» длиннее 6 знаков');

        NumberSpeller::for('ru')->spellDecimal('1.1234567');
    }
}
