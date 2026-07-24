<?php

declare(strict_types=1);

/**
 * Английские числительные (короткая шкала, американская норма без «and»).
 *
 * Разделы: units (0–9), teens (10–19), tens (20–90), scales (разряды троек),
 * hundred, point (разделитель дробной части), minus.
 */

return [
    'minus' => 'minus',
    'zero' => 'zero',
    'hundred' => 'hundred',
    'point' => 'point',

    'units' => [
        1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five',
        6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine',
    ],

    'teens' => [
        10 => 'ten', 11 => 'eleven', 12 => 'twelve', 13 => 'thirteen',
        14 => 'fourteen', 15 => 'fifteen', 16 => 'sixteen',
        17 => 'seventeen', 18 => 'eighteen', 19 => 'nineteen',
    ],

    'tens' => [
        2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty',
        6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety',
    ],

    // Разряды короткой шкалы: индекс тройки (1 = тысячи, 2 = миллионы …).
    // Английские разряды не изменяются по числу: two million, not millions.
    'scales' => [
        1 => 'thousand',
        2 => 'million',
        3 => 'billion',
        4 => 'trillion',
        5 => 'quadrillion',
        6 => 'quintillion',
    ],
];
