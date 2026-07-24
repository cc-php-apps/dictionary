<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Speller;

use CloudCastle\Dictionary\Gender;

/**
 * Английские числительные: короткая шкала (thousand/million/billion…),
 * американская норма без «and», дефис в 21–99, дробная часть по цифрам
 * («three point one four»).
 */
final class EnglishSpeller extends AbstractSpeller
{
    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function spell(int $number, Gender $gender = Gender::Masculine): string
    {
        if ($number === 0) {
            return $this->word('zero');
        }

        $groups = $this->groups($number);
        $last = \count($groups) - 1;
        $words = str_starts_with((string) $number, '-') ? [$this->word('minus')] : [];

        foreach ($groups as $index => $group) {
            if ($group === 0) {
                continue;
            }

            $scale = $last - $index;
            $words[] = $this->triple($group);

            if ($scale > 0) {
                $words[] = $this->wordMap('scales')[$scale];
            }
        }

        return implode(' ', $words);
    }

    /**
     * Дробная часть по цифрам: «three point one four».
     *
     * @param int $integer целая часть
     * @param string $fraction цифры дробной части
     *
     * @return string дробное число прописью без знака
     */
    #[\Override]
    protected function decimalWords(int $integer, string $fraction): string
    {
        return implode(' ', [
            $this->spell($integer),
            $this->word('point'),
            $this->digitByDigit($fraction, $this->word('zero'), $this->wordMap('units')[1]),
        ]);
    }

    /**
     * Тройка цифр прописью: «one hundred twenty-three».
     *
     * @param int $group тройка цифр (1–999)
     *
     * @return string тройка прописью
     */
    private function triple(int $group): string
    {
        $words = [];
        $hundreds = intdiv($group, 100);
        $rest = $group % 100;

        if ($hundreds > 0) {
            $words[] = $this->wordMap('units')[$hundreds] . ' ' . $this->word('hundred');
        }

        if ($rest > 0) {
            $words[] = $this->tens($rest);
        }

        return implode(' ', $words);
    }

    /**
     * Число 1–99 прописью: десятки и единицы через дефис («twenty-one»).
     *
     * @param int $number число 1–99
     *
     * @return string число прописью
     */
    private function tens(int $number): string
    {
        if ($number < 10) {
            return $this->wordMap('units')[$number];
        }

        if ($number < 20) {
            return $this->wordMap('teens')[$number];
        }

        $tens = $this->wordMap('tens')[intdiv($number, 10)];
        $unit = $number % 10;

        return $unit === 0 ? $tens : $tens . '-' . $this->wordMap('units')[$unit];
    }
}
