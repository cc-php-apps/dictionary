<?php

declare(strict_types=1);

/**
 * Французские числительные (длинная шкала, традиционная орфография).
 *
 * Особенности: 70 = soixante-dix (60+10), 80 = quatre-vingts, 90 =
 * quatre-vingt-dix; «et un» в 21/31/41/51/61/71; «cents» с s только
 * в конце числа; mille — неизменяемое; million/milliard — существительные
 * (un million, deux millions).
 */

return [
    'minus' => 'moins',
    'zero' => 'zéro',
    'comma' => 'virgule',
    'hundred' => 'cent',
    'thousand' => 'mille',

    // «une» — женская форма единицы (vingt et une).
    'one_feminine' => 'une',

    'units' => [
        1 => 'un', 2 => 'deux', 3 => 'trois', 4 => 'quatre', 5 => 'cinq',
        6 => 'six', 7 => 'sept', 8 => 'huit', 9 => 'neuf',
    ],

    'teens' => [
        10 => 'dix', 11 => 'onze', 12 => 'douze', 13 => 'treize',
        14 => 'quatorze', 15 => 'quinze', 16 => 'seize',
        17 => 'dix-sept', 18 => 'dix-huit', 19 => 'dix-neuf',
    ],

    // Десятки 20–60 регулярные; 70/80/90 составляются алгоритмом.
    'tens' => [
        2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante',
        6 => 'soixante', 8 => 'quatre-vingt',
    ],

    // Разряды длинной шкалы от миллиона: [ед. число, мн. число].
    'scales' => [
        2 => ['singular' => 'million', 'plural' => 'millions'],
        3 => ['singular' => 'milliard', 'plural' => 'milliards'],
        4 => ['singular' => 'billion', 'plural' => 'billions'],
        5 => ['singular' => 'billiard', 'plural' => 'billiards'],
        6 => ['singular' => 'trillion', 'plural' => 'trillions'],
    ],
];
