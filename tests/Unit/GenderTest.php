<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Unit;

use CloudCastle\Dictionary\Gender;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

/**
 * Род/пол: коды словарных данных и покрытие полов.
 */
#[CoversClass(Gender::class)]
final class GenderTest extends TestCase
{
    /**
     * @return iterable<string, array{string, Gender}>
     */
    public static function codes(): iterable
    {
        yield 'мужской' => ['m', Gender::Masculine];

        yield 'женский' => ['f', Gender::Feminine];

        yield 'средний' => ['n', Gender::Neuter];

        yield 'общий' => ['c', Gender::Common];
    }

    #[DataProvider('codes')]
    public function testFromCode(string $code, Gender $expected): void
    {
        self::assertSame($expected, Gender::fromCode($code));
    }

    public function testFromCodeRejectsUnknown(): void
    {
        $this->expectException(ValueError::class);

        Gender::fromCode('x');
    }

    /**
     * @return iterable<string, array{Gender, bool, bool}>
     */
    public static function coverage(): iterable
    {
        yield 'Masculine' => [Gender::Masculine, true, false];

        yield 'Feminine' => [Gender::Feminine, false, true];

        yield 'Neuter' => [Gender::Neuter, false, false];

        yield 'Common' => [Gender::Common, true, true];
    }

    #[DataProvider('coverage')]
    public function testGenderCoverage(Gender $gender, bool $masculine, bool $feminine): void
    {
        self::assertSame($masculine, $gender->coversMasculine());
        self::assertSame($feminine, $gender->coversFeminine());
    }
}
