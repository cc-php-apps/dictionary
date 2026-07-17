<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Load;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\WordClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Нагрузочные сценарии: большой пользовательский словарь и массовый поиск.
 */
#[CoversClass(Dictionary::class)]
final class BulkLookupTest extends TestCase
{
    private const ENTRIES = 20_000;

    private const MEMORY_BUDGET_BYTES = 64 * 1024 * 1024;

    public function testBigCustomDictionaryLookups(): void
    {
        $before = memory_get_usage();
        $data = [];

        for ($i = 0; $i < self::ENTRIES; $i++) {
            $data['лемма' . $i] = ['g' => 'm', 'f' => ['gen:sg' => 'форма' . $i]];
        }

        $dict = Dictionary::fromArray($data);

        self::assertCount(self::ENTRIES, $dict);

        // массовый поиск по леммам и формам (индекс строится один раз)
        for ($i = 0; $i < self::ENTRIES; $i += 100) {
            self::assertSame('лемма' . $i, $dict->find('лемма' . $i)?->lemma);
            self::assertSame('лемма' . $i, $dict->find('форма' . $i)?->lemma);
        }

        self::assertLessThan(self::MEMORY_BUDGET_BYTES, memory_get_usage() - $before);
    }

    public function testMergeOfBigDictionariesKeepsAllEntries(): void
    {
        $left = [];
        $right = [];

        for ($i = 0; $i < 5_000; $i++) {
            $left['левый' . $i] = ['g' => 'm'];
            $right['правый' . $i] = ['g' => 'f'];
        }

        $merged = Dictionary::fromArray($left)->merge(Dictionary::fromArray($right));

        self::assertCount(10_000, $merged);
        self::assertTrue($merged->has('левый4999'));
        self::assertTrue($merged->has('правый4999'));
    }

    public function testRepeatedMissesAreStable(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);

        for ($i = 0; $i < 10_000; $i++) {
            self::assertNull($dict->find('несуществующее' . $i));
        }
    }
}
