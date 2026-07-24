<?php

declare(strict_types=1);

/**
 * Честное сравнение качества кода: ЕДИНЫЕ инструменты и настройки проекта
 * (PHPStan max + strict, PHPCS PSR-12, PHPMD с phpmd.xml) прогоняются на
 * исходниках каждого участника из vendor. Меньше нарушений — лучше.
 *
 * Покрытие и MSI аналогов локально не измеримы (их тесты не поставляются
 * пакетом) — строки помечаются «н/д» и в подсчёт победителя не входят.
 *
 * Дополняет var/comparison/results.json секцией extra_matrices «Качество кода»
 * (числовая матрица) — запускать ПОСЛЕ compare.php, ДО generate.php.
 *
 * @internal инструмент разработки
 */

$root = dirname(__DIR__);
$resultsPath = $root . '/var/comparison/results.json';

if (!is_file($resultsPath)) {
    fwrite(STDERR, "Нет var/comparison/results.json — сначала запустите benchmarks/compare.php\n");
    exit(1);
}

/** @var array<string, string> $targets участник → каталог исходников */
$targets = [
    'cloud-castle/dictionary' => 'src',
    'doctrine/inflector' => 'vendor/doctrine/inflector/src',
    'symfony/string' => 'vendor/symfony/string',
    'icanboogie/inflector' => 'vendor/icanboogie/inflector/lib',
    'illuminate/support' => 'vendor/illuminate/support',
];

/**
 * Запуск команды с кодом возврата и stdout (две попытки при сбое).
 *
 * @param list<int> $validCodes коды возврата, при которых вывод достоверен
 *
 * @return ?string stdout либо null, если инструмент не отработал достоверно
 */
$capture = static function (string $command, array $validCodes): ?string {
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $output = [];
        $code = 1;
        exec($command . ' 2>/dev/null', $output, $code);

        if (in_array($code, $validCodes, true)) {
            return implode("\n", $output);
        }
    }

    return null;
};

/**
 * Число ошибок PHPStan (level max + strict-правила проекта) в каталоге.
 *
 * Коды возврата PHPStan: 0 — чисто, 1 — найдены ошибки анализа.
 */
$phpstanErrors = static function (string $path) use ($root, $capture): ?int {
    $command = sprintf(
        'cd %s && vendor/bin/phpstan analyse %s --no-progress --error-format=json --memory-limit=1G',
        escapeshellarg($root),
        escapeshellarg($path),
    );
    $stdout = $capture($command, [0, 1]);

    if ($stdout === null) {
        return null;
    }

    /** @var array{totals?: array{errors?: int, file_errors?: int}}|null $decoded */
    $decoded = json_decode($stdout, true);

    if (!is_array($decoded) || !isset($decoded['totals'])) {
        return null;
    }

    return (int) ($decoded['totals']['errors'] ?? 0) + (int) ($decoded['totals']['file_errors'] ?? 0);
};

/**
 * Число нарушений PHPCS (PSR-12, ошибки + предупреждения) в каталоге.
 *
 * Коды возврата PHPCS: 0 — чисто, 1/2 — найдены нарушения, 3 — часть
 * файлов не разобрана (отчёт частичен и лишь занижает счёт участника).
 */
$phpcsViolations = static function (string $path) use ($root, $capture): ?int {
    $command = sprintf(
        'cd %s && vendor/bin/phpcs --standard=PSR12 -q --report=json %s',
        escapeshellarg($root),
        escapeshellarg($path),
    );
    $stdout = $capture($command, [0, 1, 2, 3]);

    if ($stdout === null) {
        return null;
    }

    /** @var array{totals?: array{errors?: int, warnings?: int}}|null $decoded */
    $decoded = json_decode($stdout, true);

    if (!is_array($decoded) || !isset($decoded['totals'])) {
        return null;
    }

    return (int) ($decoded['totals']['errors'] ?? 0) + (int) ($decoded['totals']['warnings'] ?? 0);
};

/**
 * Число нарушений PHPMD (правила phpmd.xml проекта) в каталоге.
 *
 * Коды возврата PHPMD: 0 — чисто, 2 — найдены нарушения; 1 — ошибка запуска.
 */
$phpmdViolations = static function (string $path) use ($root, $capture): ?int {
    $command = sprintf(
        'cd %s && vendor/bin/phpmd %s json phpmd.xml',
        escapeshellarg($root),
        escapeshellarg($path),
    );
    $stdout = $capture($command, [0, 2]);

    if ($stdout === null) {
        return null;
    }

    /** @var array{files?: list<array{violations?: list<mixed>}>}|null $decoded */
    $decoded = json_decode($stdout, true);

    if (!is_array($decoded)) {
        return null;
    }

    $count = 0;

    foreach ($decoded['files'] ?? [] as $file) {
        $count += count($file['violations'] ?? []);
    }

    return $count;
};

$metrics = [
    'PHPStan (level max + strict), ошибок' => $phpstanErrors,
    'PHPCS (PSR-12), нарушений' => $phpcsViolations,
    'PHPMD (правила проекта), нарушений' => $phpmdViolations,
];

$rows = [];

foreach ($metrics as $label => $probe) {
    $values = [];

    foreach ($targets as $name => $path) {
        fwrite(STDERR, sprintf("… %s → %s\n", $label, $name));
        $values[$name] = $probe($path);
    }

    $rows[] = ['label' => $label, 'values' => $values, 'counted' => true];
}

// Покрытие и MSI: наши значения — из фактических отчётов; аналоги — «н/д».
$coverage = null;
$cloverPath = $root . '/var/coverage/clover.xml';

if (is_file($cloverPath)) {
    $xml = @simplexml_load_file($cloverPath);
    $m = $xml === false ? null : $xml->project->metrics;

    if ($m !== null) {
        $statements = (int) $m['statements'];
        $covered = (int) $m['coveredstatements'];
        $coverage = $statements > 0 ? round($covered * 100 / $statements, 2) : null;
    }
}

$msi = null;
$summaryPath = $root . '/var/infection/summary.log';

if (is_file($summaryPath)) {
    $summary = (string) file_get_contents($summaryPath);
    $killed = preg_match('/Killed:\s*(\d+)/', $summary, $mk) === 1 ? (int) $mk[1] : 0;
    $escaped = preg_match('/Escaped:\s*(\d+)/', $summary, $me) === 1 ? (int) $me[1] : 0;
    $errored = preg_match('/Errored:\s*(\d+)/', $summary, $mr) === 1 ? (int) $mr[1] : 0;
    $timedOut = preg_match('/Timed Out:\s*(\d+)/', $summary, $mt) === 1 ? (int) $mt[1] : 0;
    $detected = $killed + $errored + $timedOut;
    $total = $detected + $escaped;
    $msi = $total > 0 ? round($detected * 100 / $total, 2) : null;
}

$informational = [
    ['label' => 'Покрытие строк тестами, %', 'own' => $coverage],
    ['label' => 'Infection MSI (мутации), %', 'own' => $msi],
];

foreach ($informational as $info) {
    if ($info['own'] === null) {
        continue;
    }

    $values = [];

    foreach (array_keys($targets) as $name) {
        $values[$name] = $name === 'cloud-castle/dictionary' ? $info['own'] : null;
    }

    $rows[] = ['label' => $info['label'], 'values' => $values, 'counted' => false];
}

/** @var array<string, mixed> $results */
$results = json_decode((string) file_get_contents($resultsPath), true, 512, JSON_THROW_ON_ERROR);
$results['quality'] = [
    'title' => 'Качество кода',
    'note' => 'Единые инструменты и настройки проекта прогнаны на исходниках каждого участника; '
        . 'меньше нарушений — лучше. «н/д» — не измеримо из пакета (тесты аналогов не поставляются) либо инструмент не отработал',
    'participants' => array_keys($targets),
    'rows' => $rows,
];

file_put_contents(
    $resultsPath,
    json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n",
);

echo "Качество кода добавлено в var/comparison/results.json\n";
