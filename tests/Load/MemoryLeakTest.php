<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Load;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use CloudCastle\Dictionary\WordClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Отсутствие утечек памяти: повторение операций после прогрева кэшей
 * и ленивых индексов не увеличивает потребление памяти процесса.
 */
#[CoversClass(Dictionary::class)]
#[CoversClass(NumberSpeller::class)]
final class MemoryLeakTest extends TestCase
{
    /** Допуск на шум аллокатора между замерами. */
    private const TOLERANCE_BYTES = 64 * 1024;

    public function testRepeatedLookupsDoNotLeak(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);

        // прогрев ленивых индексов промахами: индексы строятся при первом
        // обращении независимо от слова, а результат не запоминается PHPStan
        self::assertNull($dict->find('прогревочный-промах'));
        self::assertNull($dict->findLoose('прогревочный-промах'));
        self::assertNull($dict->formOf('прогревочный-промах', 'nom:sg'));

        $before = memory_get_usage();
        $sink = 0;

        for ($i = 0; $i < 200_000; $i++) {
            $sink += $dict->find('людьми') instanceof \CloudCastle\Dictionary\WordEntry ? 1 : 0;
            $sink += $dict->findLoose('Ребенок') instanceof \CloudCastle\Dictionary\WordEntry ? 1 : 0;
            $sink += $dict->formOf('человек', 'gen:pl') !== null ? 1 : 0;
            $sink += $dict->agree($i, 'человек') !== null ? 1 : 0;
        }

        self::assertSame(800_000, $sink);
        self::assertLessThan(self::TOLERANCE_BYTES, memory_get_usage() - $before);
    }

    public function testRepeatedSpellDoesNotLeak(): void
    {
        $spellers = [];

        foreach (NumberSpeller::available() as $language) {
            $spellers[] = NumberSpeller::for($language);
        }

        // прогревочный раунд: интернирование строк и буферы аллокатора
        // выделяются при первом проходе и не относятся к утечкам
        $sink = 0;

        for ($i = 0; $i < 50_000; $i++) {
            foreach ($spellers as $speller) {
                $sink += \strlen($speller->spell($i * 31 - 700_000));
            }
        }

        $before = memory_get_usage();

        for ($i = 0; $i < 50_000; $i++) {
            foreach ($spellers as $speller) {
                $sink += \strlen($speller->spell($i * 31 - 700_000));
            }
        }

        self::assertGreaterThan(0, $sink);
        self::assertLessThan(self::TOLERANCE_BYTES, memory_get_usage() - $before);
    }

    public function testRepeatedMergeDoesNotAccumulate(): void
    {
        $base = Dictionary::fromArray(['слово' => ['g' => 'n']], 'ru');
        $user = Dictionary::fromArray(['слово' => ['g' => 'm']]);

        // временные словари после выхода из итерации освобождаются целиком
        $before = memory_get_usage();
        $sink = 0;

        for ($i = 0; $i < 10_000; $i++) {
            $sink += $base->merge($user)->count();
        }

        self::assertSame(10_000, $sink);
        self::assertLessThan(self::TOLERANCE_BYTES, memory_get_usage() - $before);
    }
}
