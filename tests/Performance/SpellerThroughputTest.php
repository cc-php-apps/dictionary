<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Performance;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use CloudCastle\Dictionary\WordClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Бюджеты производительности спеллера и согласования с числом.
 *
 * Бюджеты выставлены с большим запасом от реальных замеров, чтобы ловить
 * деградации на порядок, а не шум CI.
 */
#[CoversClass(NumberSpeller::class)]
final class SpellerThroughputTest extends TestCase
{
    private const ITERATIONS = 50_000;

    public function testSpellWithinBudget(): void
    {
        $speller = NumberSpeller::for('ru');
        $startedAt = microtime(true);
        $sink = 0;

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $sink += \strlen($speller->spell(123_456_789));
        }

        self::assertGreaterThan(0, $sink);
        self::assertLessThan(5.0, microtime(true) - $startedAt);
    }

    public function testCachedFactoryWithinBudget(): void
    {
        NumberSpeller::for('en');
        $startedAt = microtime(true);
        $sink = 0;

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $sink += \strlen(NumberSpeller::for('en')->spell(42));
        }

        self::assertGreaterThan(0, $sink);
        self::assertLessThan(1.0, microtime(true) - $startedAt);
    }

    public function testAgreeWithinBudget(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);
        $startedAt = microtime(true);
        $sink = 0;

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $sink += $dict->agree($i, 'человек') !== null ? 1 : 0;
        }

        self::assertSame(self::ITERATIONS, $sink);
        self::assertLessThan(1.0, microtime(true) - $startedAt);
    }

    public function testFindLooseWithinBudget(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);
        $dict->findLoose('Ребенок');
        $startedAt = microtime(true);
        $sink = 0;

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $sink += $dict->findLoose('Ребенок') instanceof \CloudCastle\Dictionary\WordEntry ? 1 : 0;
        }

        self::assertSame(self::ITERATIONS, $sink);
        self::assertLessThan(1.0, microtime(true) - $startedAt);
    }
}
