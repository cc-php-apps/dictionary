<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Plural;

/**
 * Категория множественного числа по CLDR: выбор словоформы при количестве.
 *
 * Русский различает one/few/many («1 яблоко, 2 яблока, 5 яблок»),
 * западноевропейские языки — one/other.
 */
enum PluralCategory: string
{
    /** Единственное число: 1 яблоко, one apple. */
    case One = 'one';

    /** Малое количество (русский): 2–4 яблока. */
    case Few = 'few';

    /** Большое количество (русский): 5 яблок, 11 яблок. */
    case Many = 'many';

    /** Остальные случаи (западноевропейские языки): apples. */
    case Other = 'other';
}
