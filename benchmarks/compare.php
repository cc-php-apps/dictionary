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

/** Выверенные слова словаря (леммы en/Noun) — представительная разнородная
 * нагрузка. Захардкожены, чтобы память конкурентов замерялась без загрузки
 * нашего словаря в их изолированный процесс. */
$words = [
    'man', 'woman', 'child', 'person', 'tooth', 'foot', 'mouse', 'goose', 'ox',
    'sheep', 'deer', 'fish', 'series', 'species', 'crisis', 'analysis', 'basis',
    'phenomenon', 'criterion', 'datum', 'medium', 'index', 'matrix', 'vertex',
    'axis', 'leaf', 'knife', 'wife', 'life', 'cactus',
];

$naive = static function (string $word): string {
    if (preg_match('/(s|x|z|ch|sh)$/', $word)) {
        return $word . 'es';
    }

    return $word . 's';
};

// Все операции устроены одинаково — прямой foreach с одним вызовом на слово,
// без array_map/обёрток. Ленивые фабрики создают инфлектор/словарь только при
// вызове — для честной изоляции памяти (при `--memory <target>` в процесс
// попадает лишь целевая библиотека, а не все инфлекторы сразу).
/** @var array<string, callable(): callable(): array<int, ?string>> $makeOperation */
$makeOperation = [
    'cloud-castle/dictionary' => static function () use ($words): callable {
        $dict = Dictionary::load('en', WordClass::Noun);

        return static function () use ($dict, $words): array {
            $out = [];

            foreach ($words as $w) {
                $out[] = $dict->formOf($w, 'nom:pl');
            }

            return $out;
        };
    },
    'doctrine/inflector' => static function () use ($words): callable {
        $doctrine = InflectorFactory::create()->build();

        return static function () use ($doctrine, $words): array {
            $out = [];

            foreach ($words as $w) {
                $out[] = $doctrine->pluralize($w);
            }

            return $out;
        };
    },
    'symfony/string' => static function () use ($words): callable {
        $symfony = new EnglishInflector();

        return static function () use ($symfony, $words): array {
            $out = [];

            foreach ($words as $w) {
                $forms = $symfony->pluralize($w);
                $out[] = (string) end($forms);
            }

            return $out;
        };
    },
    'icanboogie/inflector' => static function () use ($words): callable {
        $icanboogie = Inflector::get();

        return static function () use ($icanboogie, $words): array {
            $out = [];

            foreach ($words as $w) {
                $out[] = $icanboogie->pluralize($w);
            }

            return $out;
        };
    },
    'illuminate/support' => static fn (): callable => static function () use ($words): array {
        $out = [];

        foreach ($words as $w) {
            $out[] = Str::plural($w);
        }

        return $out;
    },
    'native/naive' => static fn (): callable => static function () use ($naive, $words): array {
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
    $make = $makeOperation[$memoryTarget] ?? null;

    if ($make === null) {
        fwrite(STDERR, "Неизвестный аналог: {$memoryTarget}\n");
        exit(1);
    }

    $operation = $make();

    for ($i = 0; $i < ITERATIONS; $i++) {
        $operation();
    }

    echo (int) round(memory_get_peak_usage(false) / 1024);
    exit(0);
}

/** @var array<string, callable(): array<int, ?string>> $operations */
$operations = array_map(static fn (callable $make): callable => $make(), $makeOperation);

/**
 * Матрица корректности: правильно ли решение образует форму каждого трудного
 * слова. Заполняется реальными вызовами — ничего не выдумано.
 *
 * @var array<string, callable(string): string> $pluralizers
 */
$dict = Dictionary::load('en', WordClass::Noun);
$doctrine = InflectorFactory::create()->build();
$icanboogie = Inflector::get();
$symfony = new EnglishInflector();

$pluralizers = [
    'cloud-castle/dictionary' => static fn (string $w): string => (string) $dict->formOf($w, 'nom:pl'),
    'doctrine/inflector' => $doctrine->pluralize(...),
    'symfony/string' => static function (string $w) use ($symfony): string {
        $forms = $symfony->pluralize($w);

        return (string) end($forms);
    },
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
        'operation' => 'Пик памяти на ' . number_format(ITERATIONS, 0, '.', ' ') . ' операций (изолированный процесс, только целевая библиотека)',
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
