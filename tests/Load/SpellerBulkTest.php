<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Load;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use CloudCastle\Dictionary\WordClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Нагрузочные сценарии спеллера и согласования: массовые операции
 * на всех языках поставки в пределах бюджета памяти.
 */
#[CoversClass(NumberSpeller::class)]
final class SpellerBulkTest extends TestCase
{
    private const MEMORY_BUDGET_BYTES = 16 * 1024 * 1024;

    public function testBulkSpellAcrossLanguages(): void
    {
        $before = memory_get_usage();
        $sink = 0;

        foreach (NumberSpeller::available() as $language) {
            $speller = NumberSpeller::for($language);

            for ($i = 0; $i < 10_000; $i++) {
                $sink += \strlen($speller->spell($i * 977 - 5_000_000));
            }
        }

        self::assertGreaterThan(0, $sink);
        self::assertLessThan(self::MEMORY_BUDGET_BYTES, memory_get_usage() - $before);
    }

    public function testBulkDecimalSpell(): void
    {
        $speller = NumberSpeller::for('ru');
        $sink = 0;

        for ($i = 0; $i < 10_000; $i++) {
            $sink += \strlen($speller->spellDecimal($i . '.' . ($i % 1000)));
        }

        self::assertGreaterThan(0, $sink);
    }

    public function testBulkAgree(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);
        $sink = 0;

        for ($i = -25_000; $i < 25_000; $i++) {
            $sink += $dict->agree($i, 'человек') !== null ? 1 : 0;
        }

        self::assertSame(50_000, $sink);
    }
}
