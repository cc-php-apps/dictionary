<?php

declare(strict_types=1);

/**
 * Переиспользуемый генератор сравнительной документации из честных
 * результатов сравнения (var/comparison/results.json, созданного compare.php).
 *
 * Генерирует четыре таблицы в фиксированном порядке — возможности,
 * безопасность, производительность, память (последняя — только если применимо) —
 * с графой «🏆 Победитель» в:
 *   - README.md (между маркерами COMPARISON, русский — корень репозитория)
 *   - wiki/docs/<код>/Comparison.md для всех шести языков (ru en de fr es it):
 *     метки таблиц локализованы словарём, названия возможностей и операций —
 *     на русском (авторитетный контент), не-русские версии несут плашку перевода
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
 * Локализация меток таблиц по языкам. Названия возможностей/операций берутся
 * из results.json (русский) — авторитетный контент; здесь только обёртки.
 *
 * @var array<string, array<string, string>> $i18n
 */
$i18n = [
    'ru' => [
        'name' => '🇷🇺 Русский', 'title' => 'Сравнение с аналогами',
        'intro' => "Все таблицы ниже **сгенерированы автоматически** из честных сравнительных\n"
            . "тестов (`benchmarks/compare.php`) на ОДИНАКОВОЙ операции для всех аналогов,\nPHP %s, без Xdebug.",
        'sec1' => 'Функциональность', 'sec2' => 'Безопасность и корректность',
        'sec3' => 'Производительность', 'sec4' => 'Потребление памяти',
        'feature' => 'Возможность', 'property' => 'Свойство', 'total' => 'Всего',
        'solution' => 'Решение', 'verdict' => 'Итог', 'time' => 'Время', 'peak' => 'Пиковая память',
        'win_perf' => 'быстрейшее среди библиотек', 'win_mem' => 'легчайшее среди библиотек',
        'baseline' => 'базовый уровень (не библиотека)', 'analog' => 'аналог',
        'note' => "¹ Базовый уровень (нативные вызовы/примитивы без полноты решения) показан\n"
            . 'для контекста и не претендует на победу среди библиотек-аналогов.',
        'stub' => '',
    ],
    'en' => [
        'name' => '🇬🇧 English', 'title' => 'Comparison with alternatives',
        'intro' => "All tables below are **generated automatically** from honest comparative\n"
            . "benchmarks (`benchmarks/compare.php`) over the SAME operation for every alternative,\nPHP %s, without Xdebug.",
        'sec1' => 'Functionality', 'sec2' => 'Safety and correctness',
        'sec3' => 'Performance', 'sec4' => 'Memory usage',
        'feature' => 'Feature', 'property' => 'Property', 'total' => 'Total',
        'solution' => 'Solution', 'verdict' => 'Verdict', 'time' => 'Time', 'peak' => 'Peak memory',
        'win_perf' => 'fastest among libraries', 'win_mem' => 'lightest among libraries',
        'baseline' => 'baseline (not a library)', 'analog' => 'alternative',
        'note' => "¹ The baseline (native calls/primitives without a complete solution) is shown\n"
            . 'for context and does not claim a win among library alternatives.',
        'stub' => "> **Note:** feature and operation names are kept in Russian (authoritative content);\n"
            . '> the numbers and 🏆 winners are language-neutral.',
    ],
    'de' => [
        'name' => '🇩🇪 Deutsch', 'title' => 'Vergleich mit Alternativen',
        'intro' => "Alle Tabellen unten werden **automatisch generiert** aus ehrlichen\n"
            . "Vergleichs-Benchmarks (`benchmarks/compare.php`) über DIESELBE Operation,\nPHP %s, ohne Xdebug.",
        'sec1' => 'Funktionalität', 'sec2' => 'Sicherheit und Korrektheit',
        'sec3' => 'Leistung', 'sec4' => 'Speicherverbrauch',
        'feature' => 'Funktion', 'property' => 'Eigenschaft', 'total' => 'Gesamt',
        'solution' => 'Lösung', 'verdict' => 'Ergebnis', 'time' => 'Zeit', 'peak' => 'Spitzenspeicher',
        'win_perf' => 'schnellste unter den Bibliotheken', 'win_mem' => 'leichteste unter den Bibliotheken',
        'baseline' => 'Basiswert (keine Bibliothek)', 'analog' => 'Alternative',
        'note' => "¹ Der Basiswert (native Aufrufe ohne vollständige Lösung) dient dem Kontext\n"
            . 'und beansprucht keinen Sieg unter den Bibliotheken.',
        'stub' => "> **Hinweis:** Funktions- und Operationsnamen bleiben auf Russisch (maßgeblicher Inhalt);\n"
            . '> die Zahlen und 🏆 Gewinner sind sprachneutral.',
    ],
    'fr' => [
        'name' => '🇫🇷 Français', 'title' => 'Comparaison avec les alternatives',
        'intro' => "Tous les tableaux ci-dessous sont **générés automatiquement** à partir de\n"
            . "benchmarks honnêtes (`benchmarks/compare.php`) sur la MÊME opération,\nPHP %s, sans Xdebug.",
        'sec1' => 'Fonctionnalité', 'sec2' => 'Sûreté et exactitude',
        'sec3' => 'Performance', 'sec4' => 'Utilisation mémoire',
        'feature' => 'Fonction', 'property' => 'Propriété', 'total' => 'Total',
        'solution' => 'Solution', 'verdict' => 'Verdict', 'time' => 'Temps', 'peak' => 'Mémoire de pointe',
        'win_perf' => 'la plus rapide parmi les bibliothèques', 'win_mem' => 'la plus légère parmi les bibliothèques',
        'baseline' => 'référence (pas une bibliothèque)', 'analog' => 'alternative',
        'note' => "¹ La référence (appels natifs sans solution complète) est montrée pour le contexte\n"
            . 'et ne prétend pas gagner parmi les bibliothèques.',
        'stub' => "> **Note :** les noms des fonctions et opérations restent en russe (contenu de référence) ;\n"
            . '> les chiffres et les 🏆 gagnants sont indépendants de la langue.',
    ],
    'es' => [
        'name' => '🇪🇸 Español', 'title' => 'Comparación con alternativas',
        'intro' => "Todas las tablas siguientes se **generan automáticamente** a partir de\n"
            . "benchmarks honestos (`benchmarks/compare.php`) sobre la MISMA operación,\nPHP %s, sin Xdebug.",
        'sec1' => 'Funcionalidad', 'sec2' => 'Seguridad y corrección',
        'sec3' => 'Rendimiento', 'sec4' => 'Uso de memoria',
        'feature' => 'Función', 'property' => 'Propiedad', 'total' => 'Total',
        'solution' => 'Solución', 'verdict' => 'Veredicto', 'time' => 'Tiempo', 'peak' => 'Memoria máxima',
        'win_perf' => 'la más rápida entre las bibliotecas', 'win_mem' => 'la más ligera entre las bibliotecas',
        'baseline' => 'base (no es una biblioteca)', 'analog' => 'alternativa',
        'note' => "¹ La base (llamadas nativas sin solución completa) se muestra para contexto\n"
            . 'y no reclama victoria entre las bibliotecas.',
        'stub' => "> **Nota:** los nombres de funciones y operaciones se mantienen en ruso (contenido de referencia);\n"
            . '> los números y los 🏆 ganadores son independientes del idioma.',
    ],
    'it' => [
        'name' => '🇮🇹 Italiano', 'title' => 'Confronto con le alternative',
        'intro' => "Tutte le tabelle seguenti sono **generate automaticamente** da\n"
            . "benchmark onesti (`benchmarks/compare.php`) sulla STESSA operazione,\nPHP %s, senza Xdebug.",
        'sec1' => 'Funzionalità', 'sec2' => 'Sicurezza e correttezza',
        'sec3' => 'Prestazioni', 'sec4' => 'Uso della memoria',
        'feature' => 'Funzione', 'property' => 'Proprietà', 'total' => 'Totale',
        'solution' => 'Soluzione', 'verdict' => 'Verdetto', 'time' => 'Tempo', 'peak' => 'Memoria di picco',
        'win_perf' => 'la più veloce tra le librerie', 'win_mem' => 'la più leggera tra le librerie',
        'baseline' => 'base (non è una libreria)', 'analog' => 'alternativa',
        'note' => "¹ La base (chiamate native senza soluzione completa) è mostrata per contesto\n"
            . 'e non rivendica la vittoria tra le librerie.',
        'stub' => "> **Nota:** i nomi di funzioni e operazioni restano in russo (contenuto di riferimento);\n"
            . '> i numeri e i 🏆 vincitori sono indipendenti dalla lingua.',
    ],
];

/**
 * Переключатель языка со всеми шестью версиями страницы; текущий — жирным.
 *
 * @param array<string, array<string, string>> $i18n
 */
$switcher = static function (string $current, array $i18n): string {
    $parts = [];

    foreach ($i18n as $code => $labels) {
        $parts[] = $code === $current
            ? '**' . $labels['name'] . '**'
            : '[' . $labels['name'] . '](../' . $code . '/Comparison.md)';
    }

    return implode(' · ', $parts);
};

/**
 * Таблица матрицы возможностей/безопасности с итоговой строкой-победителем.
 *
 * @param array{capabilities: list<string>, matrix: array<string, list<bool>>} $section
 * @param list<string> $ordered
 */
$renderMatrix = static function (string $title, string $total, array $section, array $ordered, string $own, callable $label): string {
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

    return $head . $sep . $body . '| **' . $total . '** | ' . implode(' | ', $totalCells) . " |\n";
};

/**
 * Таблица измерения (перф/память): сортировка, 🏆 среди библиотек (не базлайнов).
 *
 * @param array{operation: string, unit: string, results: array<string, int|float>} $section
 * @param list<string> $baselines
 * @param array<string, string> $t
 */
$renderMeasure = static function (string $title, array $section, array $baselines, callable $label, string $winnerPhrase, array $t): string {
    $results = $section['results'];
    asort($results);

    $bestAnalog = null;

    foreach ($results as $name => $value) {
        if (!in_array($name, $baselines, true)) {
            $bestAnalog = $name;

            break;
        }
    }

    $out = '| ' . $t['solution'] . ' | ' . $title . ' (' . $section['unit'] . ') | ' . $t['verdict'] . " |\n|---|:---:|---|\n";

    foreach ($results as $name => $value) {
        $formatted = is_float($value) ? number_format($value, 1, ',', ' ') : number_format($value, 0, ',', ' ');

        if ($name === $bestAnalog) {
            $out .= '| 🏆 **' . $label($name) . '** | **' . $formatted . '** | ' . $winnerPhrase . ' |' . "\n";

            continue;
        }

        $verdict = in_array($name, $baselines, true) ? $t['baseline'] : $t['analog'];
        $out .= '| ' . $label($name) . ' | ' . $formatted . ' | ' . $verdict . " |\n";
    }

    return $out;
};

/**
 * Собрать блок сравнения для одного языка.
 *
 * @param array<string, string> $t
 */
$buildBlock = static function (array $t) use ($data, $ordered, $own, $baselines, $label, $renderMatrix, $renderMeasure): string {
    $block = sprintf($t['intro'], $data['php_version']) . "\n\n"
        . '### 1. ' . $t['sec1'] . "\n\n"
        . $renderMatrix($t['feature'], $t['total'], $data['features'], $ordered, $own, $label) . "\n"
        . '### 2. ' . $t['sec2'] . "\n\n"
        . $renderMatrix($t['property'], $t['total'], $data['security'], $ordered, $own, $label) . "\n"
        . '### 3. ' . $t['sec3'] . "\n\n"
        . '_' . $data['performance']['operation'] . "._\n\n"
        . $renderMeasure($t['time'], $data['performance'], $baselines, $label, $t['win_perf'], $t) . "\n";

    if (isset($data['memory'])) {
        $block .= '### 4. ' . $t['sec4'] . "\n\n"
            . '_' . $data['memory']['operation'] . "._\n\n"
            . $renderMeasure($t['peak'], $data['memory'], $baselines, $label, $t['win_mem'], $t) . "\n";
    }

    if ($baselines !== []) {
        $block .= $t['note'] . "\n";
    }

    return $block;
};

// 1. README между маркерами — русский (корень репозитория).
$readmePath = $root . '/README.md';
$readme = (string) file_get_contents($readmePath);
$start = '<!-- COMPARISON:START -->';
$end = '<!-- COMPARISON:END -->';

if (str_contains($readme, $start) && str_contains($readme, $end)) {
    $pattern = '/' . preg_quote($start, '/') . '.*' . preg_quote($end, '/') . '/s';
    $readme = preg_replace($pattern, $start . "\n\n" . $buildBlock($i18n['ru']) . "\n" . $end, $readme) ?? $readme;
    file_put_contents($readmePath, $readme);
    echo "README.md обновлён\n";
}

// 2. Wiki — все шесть языков.
foreach ($i18n as $code => $t) {
    $wikiDir = $root . '/wiki/docs/' . $code;
    @mkdir($wikiDir, 0o775, true);
    $bar = $switcher($code, $i18n);
    $stub = $t['stub'] === '' ? '' : $t['stub'] . "\n\n";
    file_put_contents(
        $wikiDir . '/Comparison.md',
        $bar . "\n\n# " . $t['title'] . "\n\n" . $stub . $buildBlock($t) . "\n---\n\n" . $bar . "\n",
    );
    echo "wiki/docs/{$code}/Comparison.md обновлён\n";
}

// 3. doc/guide (RST) — русский.
$guideDir = $root . '/doc/guide';
@mkdir($guideDir, 0o775, true);
$rst = "Сравнение с аналогами\n=====================\n\n"
    . ".. note::\n\n   Таблицы сгенерированы автоматически из сравнительных тестов\n"
    . '   (benchmarks/compare.php), PHP ' . $data['php_version'] . ".\n\n"
    . $buildBlock($i18n['ru']) . "\n";
file_put_contents($guideDir . '/comparison.rst', $rst);
echo "doc/guide/comparison.rst обновлён\n";
