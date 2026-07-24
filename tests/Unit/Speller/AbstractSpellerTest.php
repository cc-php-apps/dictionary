<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit\Speller;

use CloudCastle\Dictionary\Speller\AbstractSpeller;
use CloudCastle\Dictionary\Tests\Fixtures\GroupExposingSpeller;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Общая механика базового спеллера напрямую: точная разбивка цифр на
 * группы (без лишних ведущих нулевых групп) на всём диапазоне int.
 */
#[CoversClass(AbstractSpeller::class)]
final class AbstractSpellerTest extends TestCase
{
    /**
     * @return iterable<string, array{int, list<int>}>
     */
    public static function provideTriples(): iterable
    {
        yield 'ноль' => [0, [0]];

        yield 'одна цифра' => [7, [7]];

        yield 'ровно тройка' => [999, [999]];

        yield 'без лишней ведущей группы' => [1000, [1, 0]];

        yield 'шесть цифр' => [123456, [123, 456]];

        yield 'семь цифр' => [1234567, [1, 234, 567]];

        yield 'отрицательное' => [-1234, [1, 234]];

        yield 'int max' => [PHP_INT_MAX, [9, 223, 372, 36, 854, 775, 807]];

        yield 'int min (модуль вне int)' => [PHP_INT_MIN, [9, 223, 372, 36, 854, 775, 808]];
    }

    /**
     * @param list<int> $expected
     */
    #[DataProvider('provideTriples')]
    public function testGroupsSplitsIntoExactTriples(int $number, array $expected): void
    {
        self::assertSame($expected, $this->speller()->exposedGroups($number));
    }

    /**
     * @return iterable<string, array{int, positive-int, list<int>}>
     */
    public static function provideCustomDivisors(): iterable
    {
        yield 'группы по шесть цифр' => [1234567, 1_000_000, [1, 234567]];

        yield 'ровные группы по шесть' => [123456789012, 1_000_000, [123456, 789012]];

        yield 'по две цифры' => [12345, 100, [1, 23, 45]];

        yield 'int min по шесть цифр' => [PHP_INT_MIN, 1_000_000, [9, 223372, 36854, 775808]];
    }

    /**
     * @param positive-int $divisor
     * @param list<int> $expected
     */
    #[DataProvider('provideCustomDivisors')]
    public function testGroupsByHonoursDivisor(int $number, int $divisor, array $expected): void
    {
        self::assertSame($expected, $this->speller()->exposedGroupsBy($number, $divisor));
    }

    /**
     * Тестовый наследник, открывающий защищённую механику группировки.
     */
    private function speller(): GroupExposingSpeller
    {
        return new GroupExposingSpeller([]);
    }
}
