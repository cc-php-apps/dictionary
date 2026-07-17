<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Performance;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\WordClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Бюджеты производительности горячих путей.
 *
 * Бюджеты выставлены с большим запасом от реальных замеров, чтобы ловить
 * деградации на порядок, а не шум CI.
 */
#[CoversClass(Dictionary::class)]
final class LookupThroughputTest extends TestCase
{
    private const ITERATIONS = 100_000;

    public function testLemmaLookupWithinBudget(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);
        $startedAt = microtime(true);
        $sink = 0;

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $sink += $dict->find('человек') instanceof \CloudCastle\Dictionary\WordEntry ? 1 : 0;
        }

        self::assertSame(self::ITERATIONS, $sink);
        self::assertLessThan(1.0, microtime(true) - $startedAt);
    }

    public function testFormLookupWithinBudget(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);
        $startedAt = microtime(true);
        $sink = 0;

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $sink += $dict->find('людьми') instanceof \CloudCastle\Dictionary\WordEntry ? 1 : 0;
        }

        self::assertSame(self::ITERATIONS, $sink);
        self::assertLessThan(1.0, microtime(true) - $startedAt);
    }

    public function testCachedLoadWithinBudget(): void
    {
        Dictionary::load('en', WordClass::Noun);
        $startedAt = microtime(true);
        $sink = 0;

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $sink += Dictionary::load('en', WordClass::Noun)->count();
        }

        self::assertSame(self::ITERATIONS * 30, $sink);
        self::assertLessThan(1.0, microtime(true) - $startedAt);
    }

    public function testFormAccessWithinBudget(): void
    {
        $entry = Dictionary::load('ru', WordClass::Noun)->find('человек');
        self::assertNotNull($entry);

        $startedAt = microtime(true);
        $sink = 0;

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $sink += $entry->form('gen:pl') !== null ? 1 : 0;
        }

        self::assertSame(self::ITERATIONS, $sink);
        self::assertLessThan(0.5, microtime(true) - $startedAt);
    }
}
