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
use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use CloudCastle\Dictionary\WordClass;
use Doctrine\Inflector\InflectorFactory;
use ICanBoogie\Inflector;
use Illuminate\Support\Str;
use Symfony\Component\String\Inflector\EnglishInflector;

const ITERATIONS = 40000;
const SPELL_ITERATIONS = 20000;
const RUNS = 4;

/** Числа для замера спеллера: единицы, teens, сотни, разряды, отрицательные. */
const SPELL_NUMBERS = [
    0, 7, 21, 42, 100, 101, 999, 1000, 1001, 2000, 21000, 100000, 123456,
    999999, 1000000, 2000001, 123456789, 999999999, 1000000000,
    -42, -1001, -123456789, 5, 11, 14, 111, 114, 500000, 750, 808,
];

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

/** @var array<string, callable(): callable(): int $makeSpell Спеллер: сумма длин прописи набора чисел. */
$makeSpell = [
    'speller/cloud-castle' => static function (): callable {
        $speller = NumberSpeller::for('ru');

        return static function () use ($speller): int {
            $sum = 0;

            foreach (SPELL_NUMBERS as $n) {
                $sum += strlen($speller->spell($n));
            }

            return $sum;
        };
    },
    'speller/ext-intl' => static function (): callable {
        $formatter = new NumberFormatter('ru', NumberFormatter::SPELLOUT);

        return static function () use ($formatter): int {
            $sum = 0;

            foreach (SPELL_NUMBERS as $n) {
                $sum += strlen((string) $formatter->format($n));
            }

            return $sum;
        };
    },
];

$memoryTarget = null;

foreach ($argv as $index => $arg) {
    if ($arg === '--memory' && isset($argv[$index + 1])) {
        $memoryTarget = $argv[$index + 1];
    }
}

if ($memoryTarget !== null) {
    $make = $makeOperation[$memoryTarget] ?? $makeSpell[$memoryTarget] ?? null;

    if ($make === null) {
        fwrite(STDERR, "Неизвестный аналог: {$memoryTarget}\n");
        exit(1);
    }

    $iterations = isset($makeSpell[$memoryTarget]) ? SPELL_ITERATIONS : ITERATIONS;

    // Вклад ТОЛЬКО библиотеки, а не всего процесса: удержание (данные,
    // индексы, кэши поверх baseline интерпретатора и автолоадера) плюс
    // видимый рабочий пик операций. Пик автолоадера dev-зависимостей выше
    // рабочего сета маленьких библиотек, поэтому чистая дельта пика слепа —
    // удержание же чувствительно для каждого участника одинаково честно.
    $usageBefore = memory_get_usage(false);
    $peakBefore = memory_get_peak_usage(false);
    $operation = $make();

    for ($i = 0; $i < $iterations; $i++) {
        $operation();
    }

    $retained = memory_get_usage(false) - $usageBefore;
    $spike = max(0, memory_get_peak_usage(false) - $peakBefore);

    echo (int) round(($retained + $spike) / 1024);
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

// ext-intl не образует словоформы существительных — честные «нет» фактом.
$correctnessMatrix['ext-intl'] = array_fill(0, count(CASES), false);

// Корректность спеллера: РЕАЛЬНЫЕ вызовы нашего спеллера и ICU (ext-intl).
$intlFor = static fn (string $locale): NumberFormatter => new NumberFormatter($locale, NumberFormatter::SPELLOUT);
$intlRuFem = $intlFor('ru');
$intlRuFem->setTextAttribute(NumberFormatter::DEFAULT_RULESET, '%spellout-cardinal-feminine');

/** @var list<array{0: string, 1: bool, 2: bool}> $spellerChecks проверка → [наш результат, результат intl] */
$spellerChecks = [
    ['ru: 1000 → «одна тысяча»',
        NumberSpeller::for('ru')->spell(1000) === 'одна тысяча',
        $intlFor('ru')->format(1000) === 'одна тысяча'],
    ['ru: 21 в женском роде → «двадцать одна»',
        NumberSpeller::for('ru')->spell(21, Gender::Feminine) === 'двадцать одна',
        $intlRuFem->format(21) === 'двадцать одна'],
    ['ru: «3,14» → «три целых четырнадцать сотых»',
        NumberSpeller::for('ru')->spellDecimal('3,14') === 'три целых четырнадцать сотых',
        $intlFor('ru')->format(3.14) === 'три целых четырнадцать сотых'],
    ['es: 21 000 → «veintiún mil» (апокопа)',
        NumberSpeller::for('es')->spell(21000) === 'veintiún mil',
        $intlFor('es')->format(21000) === 'veintiún mil'],
    ['fr: 80 → «quatre-vingts»',
        NumberSpeller::for('fr')->spell(80) === 'quatre-vingts',
        $intlFor('fr')->format(80) === 'quatre-vingts'],
    ['Весь диапазон int64 прописью (PHP_INT_MAX)',
        str_contains(NumberSpeller::for('ru')->spell(PHP_INT_MAX), 'квинтиллион'),
        !preg_match('/\d/', (string) $intlFor('ru')->format(PHP_INT_MAX))],
    ['Без служебных символов в словах (de: 101 без soft hyphen)',
        NumberSpeller::for('de')->spell(101) === 'einhunderteins',
        (string) $intlFor('de')->format(101) === 'einhunderteins'],
];

$spellerCapabilities = array_column($spellerChecks, 0);
$spellerMatrix = [
    'cloud-castle/dictionary' => array_map(static fn (array $c): bool => $c[1], $spellerChecks),
    'ext-intl' => array_map(static fn (array $c): bool => $c[2], $spellerChecks),
];

// Инфлекторы чисел прописью не пишут — честные «нет» по всем проверкам.
foreach (['doctrine/inflector', 'symfony/string', 'icanboogie/inflector', 'illuminate/support', 'native/naive'] as $name) {
    $spellerMatrix[$name] = array_fill(0, count($spellerChecks), false);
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

$spellPerformance = [];
$spellMemory = [];

foreach ($makeSpell as $name => $make) {
    $operation = $make();
    $operation();
    $best = INF;

    for ($run = 0; $run < RUNS; $run++) {
        $start = hrtime(true);

        for ($i = 0; $i < SPELL_ITERATIONS; $i++) {
            $operation();
        }

        $best = min($best, (float) (hrtime(true) - $start) / 1e6);
    }

    $spellPerformance[$name] = round($best, 1);

    $command = sprintf('%s %s --memory %s', escapeshellarg(PHP_BINARY), escapeshellarg(__FILE__), escapeshellarg($name));
    $spellMemory[$name] = (int) trim((string) shell_exec($command));
}

$result = [
    'package' => 'cloud-castle/dictionary',
    'own' => 'cloud-castle/dictionary',
    'generated_at' => gmdate('c'),
    'php_version' => PHP_VERSION,
    'competitors' => [...array_keys($operations), 'ext-intl'],
    'baselines' => ['native/naive'],
    'labels' => [
        'cloud-castle/dictionary' => 'CloudCastle',
        'doctrine/inflector' => 'doctrine',
        'symfony/string' => 'symfony',
        'icanboogie/inflector' => 'icanboogie',
        'illuminate/support' => 'illuminate',
        'native/naive' => 'наивно¹',
        'ext-intl' => 'intl²',
        'speller/cloud-castle' => 'CloudCastle',
        'speller/ext-intl' => 'intl²',
    ],
    'features' => [
        'capabilities' => [
            'Многоязычные данные словоформ (несколько языков)',
            'Произвольные грамматические формы по ключу (не только plural)',
            'Обратный поиск: запись по лемме или любой словоформе',
            'Слияние пользовательских словарей с приоритетом',
            'Числа прописью: 5 языков, род, дроби, весь диапазон int',
            'Согласование словоформы с количеством (CLDR: 1 яблоко / 5 яблок)',
            'Толерантный поиск: без учёта регистра и «ё» ↔ «е»',
            'Экспорт, итерация и JSON-сериализация словаря',
            'Русские слова с беглой гласной (отец → отца, угол → угла)',
            'Не требует PHP-расширений и внешних зависимостей',
        ],
        'matrix' => [
            'cloud-castle/dictionary' => [true, true, true, true, true, true, true, true, true, true],
            'doctrine/inflector' => [false, false, false, false, false, false, false, false, false, true],
            'symfony/string' => [true, false, false, false, false, false, false, false, false, true],
            'icanboogie/inflector' => [true, false, false, false, false, false, false, false, false, true],
            'illuminate/support' => [false, false, false, false, false, false, false, false, false, false],
            'native/naive' => [false, false, false, false, false, false, false, false, false, true],
            'ext-intl' => [false, false, false, false, true, true, false, false, false, false],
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
        'operation' => 'Память самой библиотеки (не процесса): удержание + рабочий пик на ' . number_format(ITERATIONS, 0, '.', ' ') . ' операций, изолированный процесс, baseline интерпретатора и автолоадера вычтен',
        'unit' => 'KB',
        'results' => $memory,
    ],
    'extra_matrices' => [
        [
            'title' => 'Числа прописью — корректность',
            'row_title' => 'Проверка (реальный вызов)',
            'capabilities' => $spellerCapabilities,
            'matrix' => $spellerMatrix,
        ],
    ],
    'extra_measures' => [
        [
            'title' => 'Числа прописью — производительность',
            'measure' => 'Время',
            'operation' => 'Число прописью (ru) для ' . count(SPELL_NUMBERS) . ' чисел, ' . number_format(SPELL_ITERATIONS, 0, '.', ' ') . ' раз (минимум из ' . RUNS . ')',
            'unit' => 'мс',
            'results' => $spellPerformance,
            'winner' => 'быстрейшее решение',
            'baselines' => [],
        ],
        [
            'title' => 'Числа прописью — потребление памяти',
            'measure' => 'Пиковая память',
            'operation' => 'Память самой библиотеки (не процесса): удержание + рабочий пик на ' . number_format(SPELL_ITERATIONS, 0, '.', ' ') . ' операций, изолированный процесс, baseline вычтен³',
            'unit' => 'KB',
            'results' => $spellMemory,
            'winner' => 'легчайшее решение',
            'baselines' => [],
        ],
    ],
    'footnotes' => [
        '² ext-intl (ICU) — расширение PHP, а не устанавливаемая composer-библиотека; включено в сравнение как сильнейший спеллер-аналог.',
        '³ Правила ICU живут в нативной памяти расширения (вне PHP-кучи): PHP-замер видит только лёгкую обвязку intl, поэтому его число не отражает фактическую память данных ICU.',
    ],
];

@mkdir(__DIR__ . '/../var/comparison', 0o775, true);
file_put_contents(
    __DIR__ . '/../var/comparison/results.json',
    json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n",
);

echo "Сравнение записано в var/comparison/results.json\n";
