<?php

declare(strict_types=1);

/**
 * Переиспользуемый генератор сравнительной документации из честных
 * результатов сравнения (var/comparison/results.json, созданного compare.php).
 *
 * Генерирует четыре таблицы в фиксированном порядке — возможности,
 * безопасность, производительность, память (последняя — только если применимо) —
 * с графой «🏆 Победитель» в:
 *   - README.md (между маркерами COMPARISON)
 *   - wiki/docs/ru/Comparison.md
 *   - doc/guide/comparison.rst
 *
 * Файл идентичен во всех пакетах; вся специфика — в results.json.
 *
 * @internal инструмент разработки
 */

$root = dirname(__DIR__);
$resultsPath = $root . '/var/comparison/results.json';

if (!is_file($resultsPath)) {
    fwrite(STDERR, "Нет var/comparison/results.json — сначала запустите benchmarks/compare.php\n");
    exit(1);
}

/** @var array<string, mixed> $data */
$data = json_decode((string) file_get_contents($resultsPath), true, 512, JSON_THROW_ON_ERROR);

/** @var list<string> $competitors */
$competitors = $data['competitors'];
/** @var array<string, string> $labelMap */
$labelMap = $data['labels'] ?? [];
/** @var list<string> $baselines */
$baselines = $data['baselines'] ?? [];
$own = (string) $data['own'];

$label = static fn (string $name): string => $labelMap[$name] ?? $name;
$others = array_values(array_filter($competitors, static fn (string $c): bool => $c !== $own));
$ordered = array_merge([$own], $others);

/**
 * Таблица матрицы возможностей/безопасности с итоговой строкой-победителем.
 *
 * @param array{capabilities: list<string>, matrix: array<string, list<bool>>} $section
 * @param list<string> $ordered
 */
$renderMatrix = static function (string $title, array $section, array $ordered, string $own, callable $label): string {
    $head = '| ' . $title . ' | 🏆 ' . $label($own) . ' | '
        . implode(' | ', array_map($label, array_slice($ordered, 1))) . " |\n";
    $sep = '|' . str_repeat('---|', count($ordered) + 1) . "\n";
    $body = '';

    foreach ($section['capabilities'] as $index => $capability) {
        $cells = array_map(
            static fn (string $c): string => ($section['matrix'][$c][$index] ?? false) ? '✅' : '❌',
            $ordered,
        );
        $body .= '| ' . $capability . ' | ' . implode(' | ', $cells) . " |\n";
    }

    $totals = [];

    foreach ($ordered as $c) {
        $totals[$c] = count(array_filter($section['matrix'][$c] ?? []));
    }

    $max = max($totals);
    $totalCells = array_map(
        static fn (string $c): string => $totals[$c] === $max ? '**🏆 ' . $totals[$c] . '**' : (string) $totals[$c],
        $ordered,
    );

    return $head . $sep . $body . '| **Всего** | ' . implode(' | ', $totalCells) . " |\n";
};

/**
 * Таблица измерения (перф/память): сортировка, 🏆 среди библиотек (не базлайнов).
 *
 * @param array{operation: string, unit: string, results: array<string, int|float>} $section
 * @param list<string> $baselines
 */
$renderMeasure = static function (string $title, array $section, array $baselines, callable $label, string $winnerPhrase): string {
    $results = $section['results'];
    asort($results);

    $bestAnalog = null;

    foreach ($results as $name => $value) {
        if (!in_array($name, $baselines, true)) {
            $bestAnalog = $name;

            break;
        }
    }

    $out = '| Решение | ' . $title . ' (' . $section['unit'] . ") | Итог |\n|---|:---:|---|\n";

    foreach ($results as $name => $value) {
        $formatted = is_float($value) ? number_format($value, 1, ',', ' ') : number_format($value, 0, ',', ' ');

        if ($name === $bestAnalog) {
            $out .= '| 🏆 **' . $label($name) . '** | **' . $formatted . '** | ' . $winnerPhrase . ' |' . "\n";

            continue;
        }

        $verdict = in_array($name, $baselines, true) ? 'базовый уровень (не библиотека)' : 'аналог';
        $out .= '| ' . $label($name) . ' | ' . $formatted . ' | ' . $verdict . " |\n";
    }

    return $out;
};

$block = "Все таблицы ниже **сгенерированы автоматически** из честных сравнительных\n"
    . "тестов (`benchmarks/compare.php`) на ОДИНАКОВОЙ операции для всех аналогов,\n"
    . 'PHP ' . $data['php_version'] . ", без Xdebug.\n\n"
    . "### 1. Функциональность\n\n"
    . $renderMatrix('Возможность', $data['features'], $ordered, $own, $label) . "\n"
    . "### 2. Безопасность и корректность\n\n"
    . $renderMatrix('Свойство', $data['security'], $ordered, $own, $label) . "\n"
    . "### 3. Производительность\n\n"
    . '_' . $data['performance']['operation'] . "._\n\n"
    . $renderMeasure('Время', $data['performance'], $baselines, $label, 'быстрейшее среди библиотек') . "\n";

$sectionNo = 4;

if (isset($data['memory'])) {
    $block .= "### 4. Потребление памяти\n\n"
        . '_' . $data['memory']['operation'] . "._\n\n"
        . $renderMeasure('Пиковая память', $data['memory'], $baselines, $label, 'легчайшее среди библиотек') . "\n";
    $sectionNo = 5;
}

/** @var list<array{title: string, row_title: string, capabilities: list<string>, matrix: array<string, list<bool>>}> $extraMatrices */
$extraMatrices = $data['extra_matrices'] ?? [];

foreach ($extraMatrices as $extra) {
    $block .= '### ' . $sectionNo++ . '. ' . $extra['title'] . "\n\n"
        . $renderMatrix($extra['row_title'], $extra, $ordered, $own, $label) . "\n";
}

/** @var list<array{title: string, measure: string, operation: string, unit: string, results: array<string, int|float>, winner: string, baselines?: list<string>}> $extraMeasures */
$extraMeasures = $data['extra_measures'] ?? [];

foreach ($extraMeasures as $extra) {
    $block .= '### ' . $sectionNo++ . '. ' . $extra['title'] . "\n\n"
        . '_' . $extra['operation'] . "._\n\n"
        . $renderMeasure($extra['measure'], $extra, $extra['baselines'] ?? [], $label, $extra['winner']) . "\n";
}

/** @var array{title: string, note: string, participants: list<string>, rows: list<array{label: string, values: array<string, int|float|null>, counted: bool}>}|null $quality */
$quality = $data['quality'] ?? null;

if ($quality !== null) {
    $participants = $quality['participants'];
    $block .= '### ' . $sectionNo++ . '. ' . $quality['title'] . "\n\n"
        . '_' . $quality['note'] . "._\n\n"
        . '| Метрика | ' . implode(' | ', array_map($label, $participants)) . " |\n"
        . '|' . str_repeat('---|', count($participants) + 1) . "\n";
    $wins = array_fill_keys($participants, 0);

    foreach ($quality['rows'] as $row) {
        $numeric = array_filter($row['values'], static fn ($v): bool => $v !== null);
        $best = $row['counted'] && $numeric !== [] ? min($numeric) : null;
        $cells = [];

        foreach ($participants as $name) {
            $value = $row['values'][$name] ?? null;

            if ($value === null) {
                $cells[] = 'н/д';

                continue;
            }

            $formatted = is_float($value) ? number_format($value, 2, ',', ' ') : number_format($value, 0, ',', ' ');

            if ($row['counted'] && $value === $best) {
                $wins[$name]++;
                $cells[] = '**🏆 ' . $formatted . '**';

                continue;
            }

            $cells[] = $row['counted'] ? $formatted : '**' . $formatted . '**';
        }

        $block .= '| ' . $row['label'] . ' | ' . implode(' | ', $cells) . " |\n";
    }

    $maxWins = max($wins);
    $winCells = array_map(
        static fn (string $name): string => $wins[$name] === $maxWins ? '**🏆 ' . $wins[$name] . '**' : (string) $wins[$name],
        $participants,
    );
    $block .= '| **Побед** | ' . implode(' | ', $winCells) . " |\n\n";
}

if ($baselines !== []) {
    $block .= "¹ Базовый уровень (нативные вызовы/примитивы без полноты решения) показан\n"
        . "для контекста и не претендует на победу среди библиотек-аналогов.\n";
}

/** @var list<string> $footnotes */
$footnotes = $data['footnotes'] ?? [];

foreach ($footnotes as $footnote) {
    $block .= $footnote . "\n";
}

// 0. Бейджи README: три группы (packagist / gitverse / качество кода),
// значения качества — из фактических результатов прогонов.
$pkg = 'cloud-castle/dictionary';
$repo = 'https://gitverse.ru/cloud-castle/dictionary';
$shield = static fn (string $label, string $value, string $color): string =>
    'https://img.shields.io/badge/' . rawurlencode($label) . '-' . rawurlencode($value) . '-' . $color;
$release = trim((string) shell_exec('cd ' . escapeshellarg($root) . ' && git describe --tags --abbrev=0 2>/dev/null'));
$release = $release === '' ? 'v?' : $release;

$qualityValues = [];

foreach (($data['quality']['rows'] ?? []) as $row) {
    $qualityValues[$row['label']] = $row['values']['cloud-castle/dictionary'] ?? null;
}

$fmt = static function (int|float|null $value): string {
    if ($value === null) {
        return 'n/a';
    }

    return is_float($value) ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : (string) $value;
};

$packagistBadges = implode(' ', [
    '[![Packagist Version](https://img.shields.io/packagist/v/' . $pkg . '?label=packagist&color=3b82f6)](https://packagist.org/packages/' . $pkg . ')',
    '[![PHP Version](https://img.shields.io/packagist/php-v/' . $pkg . '?color=777bb4)](https://packagist.org/packages/' . $pkg . ')',
    '[![License](https://img.shields.io/packagist/l/' . $pkg . '?color=22c55e)](LICENSE)',
    '[![Downloads](https://img.shields.io/packagist/dt/' . $pkg . '?label=downloads&color=f97316)](https://packagist.org/packages/' . $pkg . ')',
    '[![Monthly Downloads](https://img.shields.io/packagist/dm/' . $pkg . '?label=monthly&color=f97316)](https://packagist.org/packages/' . $pkg . ')',
    '[![Stars](https://img.shields.io/packagist/stars/' . $pkg . '?color=eab308)](https://packagist.org/packages/' . $pkg . ')',
    '[![Dependents](https://img.shields.io/packagist/dependents/' . $pkg . '?color=8b5cf6)](https://packagist.org/packages/' . $pkg . ')',
]);

$gitverseBadges = implode(' ', [
    '[![Release](' . $shield('release', $release, '3b82f6') . ')](' . $repo . '/releases)',
    '[![CI](' . $shield('CI', 'PHP 8.1–8.5', '0ea5e9') . ')](' . $repo . '/actions)',
    '[![Wiki](' . $shield('wiki', 'страница на фичу', '14b8a6') . ')](' . $repo . '/wiki)',
    '[![Pages](' . $shield('pages', 'phpDocumentor', '6366f1') . ')](https://cloud-castle.gitverse.site/dictionary/)',
    '[![Source](' . $shield('gitverse', 'cloud--castle/dictionary', '64748b') . ')](' . $repo . ')',
]);

$qualityBadges = implode(' ', [
    '[![PHPStan](' . $shield('phpstan', 'max, ' . $fmt($qualityValues['PHPStan (level max + strict), ошибок'] ?? null) . ' ошибок', 'brightgreen') . ')](' . $repo . ')',
    '[![Psalm](' . $shield('psalm', 'level 1', 'brightgreen') . ')](' . $repo . ')',
    '[![PHPMD](' . $shield('phpmd', $fmt($qualityValues['PHPMD (правила проекта), нарушений'] ?? null) . ' нарушений', 'brightgreen') . ')](' . $repo . ')',
    '[![PHPCS](' . $shield('phpcs', 'PSR--12, ' . $fmt($qualityValues['PHPCS (PSR-12), нарушений'] ?? null), 'brightgreen') . ')](' . $repo . ')',
    '[![Coverage](' . $shield('coverage', $fmt($qualityValues['Покрытие строк тестами, %'] ?? null) . '%', 'brightgreen') . ')](' . $repo . ')',
    '[![Infection MSI](' . $shield('Infection MSI', $fmt($qualityValues['Infection MSI (мутации), %'] ?? null) . '%', 'brightgreen') . ')](' . $repo . ')',
    '[![OpenSSF Scorecard](' . $shield('OpenSSF Scorecard', 'n/a (GitVerse)', 'lightgrey') . ')](https://securityscorecards.dev/)',
]);

$badgesBlock = $packagistBadges . "\n\n" . $gitverseBadges . "\n\n" . $qualityBadges;

// 1. README между маркерами.
$readmePath = $root . '/README.md';
$readme = (string) file_get_contents($readmePath);
$badgeStart = '<!-- BADGES:START -->';
$badgeEnd = '<!-- BADGES:END -->';

if (str_contains($readme, $badgeStart) && str_contains($readme, $badgeEnd)) {
    $pattern = '/' . preg_quote($badgeStart, '/') . '.*' . preg_quote($badgeEnd, '/') . '/s';
    $readme = preg_replace($pattern, $badgeStart . "\n" . $badgesBlock . "\n" . $badgeEnd, $readme) ?? $readme;
    file_put_contents($readmePath, $readme);
    echo "README.md: бейджи обновлены\n";
}

$start = '<!-- COMPARISON:START -->';
$end = '<!-- COMPARISON:END -->';

if (str_contains($readme, $start) && str_contains($readme, $end)) {
    $pattern = '/' . preg_quote($start, '/') . '.*' . preg_quote($end, '/') . '/s';
    $readme = preg_replace($pattern, $start . "\n\n" . $block . "\n" . $end, $readme) ?? $readme;
    file_put_contents($readmePath, $readme);
    echo "README.md обновлён\n";
}

// 2. Wiki.
$wikiDir = $root . '/wiki/docs/ru';
@mkdir($wikiDir, 0o775, true);
$switcher = '**🇷🇺 Русский** · [🇬🇧 English](../en/Comparison.md)';
file_put_contents(
    $wikiDir . '/Comparison.md',
    $switcher . "\n\n# Сравнение с аналогами\n\n" . $block . "\n---\n\n" . $switcher . "\n",
);
echo "wiki/docs/ru/Comparison.md обновлён\n";

// 3. doc/guide (RST).
$guideDir = $root . '/doc/guide';
@mkdir($guideDir, 0o775, true);
$rst = "Сравнение с аналогами\n=====================\n\n"
    . ".. note::\n\n   Таблицы сгенерированы автоматически из сравнительных тестов\n"
    . '   (benchmarks/compare.php), PHP ' . $data['php_version'] . ".\n\n"
    . implode("\n", array_map(
        static fn (string $line): string => $line === '' ? '' : $line,
        explode("\n", $block),
    )) . "\n";
file_put_contents($guideDir . '/comparison.rst', $rst);
echo "doc/guide/comparison.rst обновлён\n";
