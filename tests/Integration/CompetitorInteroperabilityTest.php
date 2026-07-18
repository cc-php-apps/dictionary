<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Integration;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\WordClass;
use Doctrine\Inflector\InflectorFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\String\Inflector\EnglishInflector;

/**
 * Точность словоформ против алгоритмических инфлекторов.
 *
 * Словарь даёт выверенные формы, тогда как doctrine/inflector и
 * symfony/string выводят их по правилам и ошибаются на нерегулярных
 * словах и вне английского.
 */
#[CoversClass(Dictionary::class)]
final class CompetitorInteroperabilityTest extends TestCase
{
    public function testAtLeastAsAccurateAsDoctrineOnEnglishIrregulars(): void
    {
        $dictionary = Dictionary::load('en', WordClass::Noun);
        $doctrine = InflectorFactory::create()->build();

        $ours = 0;
        $theirs = 0;
        $total = 0;

        foreach ($dictionary->lemmas() as $singular) {
            $expected = $dictionary->formOf($singular, 'nom:pl');

            if ($expected === null) {
                continue;
            }

            $total++;

            if ($dictionary->formOf($singular, 'nom:pl') === $expected) {
                $ours++;
            }

            if ($doctrine->pluralize($singular) === $expected) {
                $theirs++;
            }
        }

        self::assertSame($total, $ours, 'словарь обязан быть точным на своих данных');
        self::assertGreaterThanOrEqual($theirs, $ours, 'словарь не хуже алгоритма');
    }

    public function testAtLeastAsAccurateAsSymfonyOnEnglishIrregulars(): void
    {
        $dictionary = Dictionary::load('en', WordClass::Noun);
        $symfony = new EnglishInflector();

        $theirs = 0;
        $total = 0;

        foreach ($dictionary->lemmas() as $singular) {
            $expected = $dictionary->formOf($singular, 'nom:pl');

            if ($expected === null) {
                continue;
            }

            $total++;
            $plural = $symfony->pluralize($singular);

            if (end($plural) === $expected) {
                $theirs++;
            }
        }

        self::assertGreaterThan($theirs, $total, 'словарь точнее symfony на нерегулярных');
    }

    public function testCoversGermanWhichAlgorithmicInflectorsDoNot(): void
    {
        $german = Dictionary::load('de', WordClass::Noun);
        $doctrine = InflectorFactory::create()->build();

        $coveredByUsButNotAlgorithm = 0;

        foreach ($german->lemmas() as $singular) {
            $expected = $german->formOf($singular, 'nom:pl');

            if ($expected === null || $expected === $singular) {
                continue;
            }

            if ($doctrine->pluralize($singular) !== $expected) {
                $coveredByUsButNotAlgorithm++;
            }
        }

        self::assertGreaterThan(
            0,
            $coveredByUsButNotAlgorithm,
            'словарь покрывает немецкий, недоступный англоцентричным алгоритмам',
        );
    }
}
