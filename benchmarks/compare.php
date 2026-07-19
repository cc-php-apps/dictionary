<?php

declare(strict_types=1);

/**
 * Сравнительный прогон cloud-castle/dictionary против алгоритмических
 * инфлекторов на ОДИНАКОВОЙ операции: образовать множественное число набора
 * трудных существительных. cloud-castle/dictionary берёт выверенную форму из
 * данных; аналоги вычисляют её по правилам. Наивное правило `+s` — baseline.
 *
 * Отдельно проверяется КОРРЕКТНОСТЬ на словах, где алгоритмы расходятся: словарь
 * даёт точную форму, аналоги ошибаются. Пишет var/comparison/results.json.
 *
 * @internal инструмент разработки
 */

require __DIR__ . '/../vendor/autoload.php';

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\WordClass;
use Doctrine\Inflector\InflectorFactory;
use ICanBoogie\Inflector;
use Illuminate\Support\Str;
use Symfony\Component\String\Inflector\EnglishInflector;

const ITERATIONS = 40000;
const RUNS = 4;

/** Трудные слова (все присутствуют в словаре) и их правильные формы мн. числа. */
const CASES = [
    'phenomenon' => 'phenomena',
    'index' => 'indices',
    'matrix' => 'matrices',
    'cactus' => 'cacti',
    'criterion' => 'criteria',
];

$dict = Dictionary::load('en', WordClass::Noun);

/** Все выверенные слова словаря — представительная разнородная нагрузка. */
$words = $dict->lemmas();

$doctrine = InflectorFactory::create()->build();
$symfony = new EnglishInflector();
$icanboogie = Inflector::get();

$symfonyPlural = static function (string $word) use ($symfony): string {
    $forms = $symfony->pluralize($word);

    return (string) end($forms);
};

$naive = static function (string $word): string {
    if (preg_match('/(s|x|z|ch|sh)$/', $word)) {
        return $word . 'es';
    }

    return $word . 's';
};

// Все операции устроены одинаково — прямой foreach с одним вызовом на слово,
// без array_map/обёрток, чтобы харнесс не давал никому форы.
/** @var array<string, callable(): mixed> $operations */
$operations = [
    'cloud-castle/dictionary' => static function () use ($dict, $words): array {
        $out = [];

        foreach ($words as $w) {
            $out[] = $dict->formOf($w, 'nom:pl');
        }

        return $out;
    },
    'doctrine/inflector' => static function () use ($doctrine, $words): array {
        $out = [];

        foreach ($words as $w) {
            $out[] = $doctrine->pluralize($w);
        }

        return $out;
    },
    'symfony/string' => static function () use ($symfonyPlural, $words): array {
        $out = [];

        foreach ($words as $w) {
            $out[] = $symfonyPlural($w);
        }

        return $out;
    },
    'icanboogie/inflector' => static function () use ($icanboogie, $words): array {
        $out = [];

        foreach ($words as $w) {
            $out[] = $icanboogie->pluralize($w);
        }

        return $out;
    },
    'illuminate/support' => static function () use ($words): array {
        $out = [];

        foreach ($words as $w) {
            $out[] = Str::plural($w);
        }

        return $out;
    },
    'native/naive' => static function () use ($naive, $words): array {
        $out = [];

        foreach ($words as $w) {
            $out[] = $naive($w);
        }

        return $out;
    },
];

$memoryTarget = null;

foreach ($argv as $index => $arg) {
    if ($arg === '--memory' && isset($argv[$index + 1])) {
        $memoryTarget = $argv[$index + 1];
    }
}

if ($memoryTarget !== null) {
    $operation = $operations[$memoryTarget] ?? null;

    if ($operation === null) {
        fwrite(STDERR, "Неизвестный аналог: {$memoryTarget}\n");
        exit(1);
    }

    for ($i = 0; $i < ITERATIONS; $i++) {
        $operation();
    }

    echo (int) round(memory_get_peak_usage(false) / 1024);
    exit(0);
}

/**
 * Матрица корректности: правильно ли решение образует форму каждого трудного
 * слова. Заполняется реальными вызовами — ничего не выдумано.
 *
 * @var array<string, callable(string): string> $pluralizers
 */
$pluralizers = [
    'cloud-castle/dictionary' => static fn (string $w): string => (string) $dict->formOf($w, 'nom:pl'),
    'doctrine/inflector' => $doctrine->pluralize(...),
    'symfony/string' => $symfonyPlural,
    'icanboogie/inflector' => static fn (string $w): string => $icanboogie->pluralize($w),
    'illuminate/support' => Str::plural(...),
    'native/naive' => $naive,
];

$correctnessMatrix = [];

foreach ($pluralizers as $name => $pluralize) {
    $row = [];

    foreach (CASES as $word => $expected) {
        $row[] = $pluralize($word) === $expected;
    }

    $correctnessMatrix[$name] = $row;
}

$performance = [];
$memory = [];

foreach ($operations as $name => $operation) {
    $operation();
    $best = INF;

    for ($run = 0; $run < RUNS; $run++) {
        $start = hrtime(true);

        for ($i = 0; $i < ITERATIONS; $i++) {
            $operation();
        }

        $best = min($best, (float) (hrtime(true) - $start) / 1e6);
    }

    $performance[$name] = round($best, 1);

    $command = sprintf('%s %s --memory %s', escapeshellarg(PHP_BINARY), escapeshellarg(__FILE__), escapeshellarg($name));
    $memory[$name] = (int) trim((string) shell_exec($command));
}

$result = [
    'package' => 'cloud-castle/dictionary',
    'own' => 'cloud-castle/dictionary',
    'generated_at' => gmdate('c'),
    'php_version' => PHP_VERSION,
    'competitors' => array_keys($operations),
    'baselines' => ['native/naive'],
    'labels' => [
        'cloud-castle/dictionary' => 'CloudCastle',
        'doctrine/inflector' => 'doctrine',
        'symfony/string' => 'symfony',
        'icanboogie/inflector' => 'icanboogie',
        'illuminate/support' => 'illuminate',
        'native/naive' => 'наивно¹',
    ],
    'features' => [
        'capabilities' => [
            'Многоязычные данные словоформ (несколько языков)',
            'Произвольные грамматические формы по ключу (не только plural)',
            'Обратный поиск: запись по лемме или любой словоформе',
            'Слияние пользовательских словарей с приоритетом',
            'Нулевые внешние зависимости',
        ],
        'matrix' => [
            'cloud-castle/dictionary' => [true, true, true, true, true],
            'doctrine/inflector' => [false, false, false, false, true],
            'symfony/string' => [true, false, false, false, true],
            'icanboogie/inflector' => [true, false, false, false, true],
            'illuminate/support' => [false, false, false, false, false],
            'native/naive' => [false, false, false, false, true],
        ],
    ],
    'security' => [
        'capabilities' => array_map(
            static fn (string $word, string $expected): string => "Правильная форма: {$word} → {$expected}",
            array_keys(CASES),
            array_values(CASES),
        ),
        'matrix' => $correctnessMatrix,
    ],
    'performance' => [
        'operation' => 'Образование мн. числа ' . count($words) . ' выверенных слов, ' . number_format(ITERATIONS, 0, '.', ' ') . ' раз (минимум из ' . RUNS . ')',
        'unit' => 'мс',
        'results' => $performance,
    ],
    'memory' => [
        'operation' => 'Пик памяти на ' . number_format(ITERATIONS, 0, '.', ' ') . ' операций (изолированный процесс)',
        'unit' => 'KB',
        'results' => $memory,
    ],
];

@mkdir(__DIR__ . '/../var/comparison', 0o775, true);
file_put_contents(
    __DIR__ . '/../var/comparison/results.json',
    json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n",
);

echo "Сравнение записано в var/comparison/results.json\n";
