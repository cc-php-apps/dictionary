<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Speller;

use CloudCastle\Dictionary\Exception\UnsupportedNumberException;
use CloudCastle\Dictionary\Gender;

/**
 * Запись чисел прописью на конкретном языке.
 *
 * Реализации покрывают весь диапазон int (включая PHP_INT_MIN) и
 * десятичные дроби из строки; внешние расширения (ext-intl) не требуются.
 */
interface SpellerInterface
{
    /**
     * Целое число прописью: `spell(123)` → «сто двадцать три».
     *
     * @param int $number целое число (полный диапазон int)
     * @param Gender $gender род согласования единиц («один»/«одна»/«одно»),
     *                       игнорируется языками без рода числительных
     *
     * @return string число прописью
     */
    public function spell(int $number, Gender $gender = Gender::Masculine): string;

    /**
     * Десятичное число из строки прописью: `spellDecimal('3.14')`.
     *
     * Разделитель дробной части — точка или запятая. Форма дробной части
     * языко-зависима: «три целых четырнадцать сотых» (ru),
     * «three point one four» (en), «trois virgule quatorze» (fr).
     *
     * @param string $number десятичное число, например «-12.5»
     *
     * @return string число прописью
     *
     * @throws UnsupportedNumberException при неверном формате строки
     *                                    или слишком длинной дробной части
     */
    public function spellDecimal(string $number): string;
}
