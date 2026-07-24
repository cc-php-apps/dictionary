<?php

declare(strict_types=1);

/**
 * Испанские числительные (длинная шкала: millón 10⁶, billón 10¹², trillón 10¹⁸;
 * 10⁹ — mil millones, 10¹⁵ — mil billones).
 *
 * Особенности: 16–29 пишутся слитно (dieciséis, veintiuno), от 31 — через
 * «y» (treinta y uno); 100 = cien, 101+ = ciento; нерегулярные сотни
 * (quinientos, setecientos, novecientos); апокопа uno → un перед разрядами
 * (veintiún mil, un millón); una — женская форма.
 */

return [
    'minus' => 'menos',
    'zero' => 'cero',
    'comma' => 'coma',

    // Женская форма единицы (veintiuna, treinta y una).
    'one_feminine' => 'una',
    // Апокопированная форма перед существительным-разрядом: un millón.
    'one_apocope' => 'un',

    'units' => [
        1 => 'uno', 2 => 'dos', 3 => 'tres', 4 => 'cuatro', 5 => 'cinco',
        6 => 'seis', 7 => 'siete', 8 => 'ocho', 9 => 'nueve',
    ],

    'teens' => [
        10 => 'diez', 11 => 'once', 12 => 'doce', 13 => 'trece',
        14 => 'catorce', 15 => 'quince', 16 => 'dieciséis',
        17 => 'diecisiete', 18 => 'dieciocho', 19 => 'diecinueve',
    ],

    // Слитные 21–29: женская и апокопированная формы образуются заменой
    // окончания «-uno» алгоритмом (veintiuna, veintiún).
    'twenties' => [
        21 => 'veintiuno', 22 => 'veintidós', 23 => 'veintitrés',
        24 => 'veinticuatro', 25 => 'veinticinco', 26 => 'veintiséis',
        27 => 'veintisiete', 28 => 'veintiocho', 29 => 'veintinueve',
    ],

    'tens' => [
        2 => 'veinte', 3 => 'treinta', 4 => 'cuarenta', 5 => 'cincuenta',
        6 => 'sesenta', 7 => 'setenta', 8 => 'ochenta', 9 => 'noventa',
    ],

    // 100 ровно — cien; в составе — ciento (ciento uno).
    'hundred_exact' => 'cien',
    'hundreds' => [
        1 => 'ciento', 2 => 'doscientos', 3 => 'trescientos', 4 => 'cuatrocientos',
        5 => 'quinientos', 6 => 'seiscientos', 7 => 'setecientos',
        8 => 'ochocientos', 9 => 'novecientos',
    ],

    'thousand' => 'mil',

    // Разряды длинной шкалы: индекс группы по 10⁶ → [ед. число, мн. число].
    'scales' => [
        1 => ['singular' => 'millón', 'plural' => 'millones'],
        2 => ['singular' => 'billón', 'plural' => 'billones'],
        3 => ['singular' => 'trillón', 'plural' => 'trillones'],
    ],
];
