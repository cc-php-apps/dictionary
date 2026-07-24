<?php

declare(strict_types=1);

/**
 * Немецкие числительные (длинная шкала, слитное написание до миллиона).
 *
 * Разделы: units (1–9, самостоятельная форма «eins» отдельно), teens, tens
 * (нерегулярные dreißig/sechzig/siebzig), hundred/thousand (склеиваемые),
 * scales (раздельные разряды с формами ед./мн. числа), comma, minus.
 */

return [
    'minus' => 'minus',
    'zero' => 'null',
    'comma' => 'Komma',

    // «eins» — самостоятельное числительное; «ein» — перед hundert/tausend;
    // «eine» — перед разрядами женского рода (Million, Milliarde …).
    'one_standalone' => 'eins',
    'one_feminine' => 'eine',

    'units' => [
        1 => 'ein', 2 => 'zwei', 3 => 'drei', 4 => 'vier', 5 => 'fünf',
        6 => 'sechs', 7 => 'sieben', 8 => 'acht', 9 => 'neun',
    ],

    'teens' => [
        10 => 'zehn', 11 => 'elf', 12 => 'zwölf', 13 => 'dreizehn',
        14 => 'vierzehn', 15 => 'fünfzehn', 16 => 'sechzehn',
        17 => 'siebzehn', 18 => 'achtzehn', 19 => 'neunzehn',
    ],

    'tens' => [
        2 => 'zwanzig', 3 => 'dreißig', 4 => 'vierzig', 5 => 'fünfzig',
        6 => 'sechzig', 7 => 'siebzig', 8 => 'achtzig', 9 => 'neunzig',
    ],

    'hundred' => 'hundert',
    'thousand' => 'tausend',

    // Разряды длинной шкалы от миллиона: [ед. число, мн. число, род].
    // Million/Milliarde/Billion/Billiarde/Trillion пишутся раздельно.
    'scales' => [
        2 => ['singular' => 'Million', 'plural' => 'Millionen', 'gender' => 'f'],
        3 => ['singular' => 'Milliarde', 'plural' => 'Milliarden', 'gender' => 'f'],
        4 => ['singular' => 'Billion', 'plural' => 'Billionen', 'gender' => 'f'],
        5 => ['singular' => 'Billiarde', 'plural' => 'Billiarden', 'gender' => 'f'],
        6 => ['singular' => 'Trillion', 'plural' => 'Trillionen', 'gender' => 'f'],
    ],
];
