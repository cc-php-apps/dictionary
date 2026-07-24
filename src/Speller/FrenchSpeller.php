<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Speller;

use CloudCastle\Dictionary\Gender;

/**
 * Французские числительные (традиционная орфография): двадцатеричные
 * 70/80/90 (soixante-dix, quatre-vingts, quatre-vingt-dix), связка «et un»,
 * согласование «vingts»/«cents», неизменяемое mille, существительные-разряды
 * million/milliard, дробная часть числом («trois virgule quatorze»).
 */
final class FrenchSpeller extends AbstractSpeller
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

            $words[] = $this->groupWords($group, $last - $index, $gender);
        }

        return implode(' ', $words);
    }

    /**
     * Дробная часть числом с озвучиванием ведущих нулей:
     * «trois virgule zéro cinq» для «3,05».
     *
     * @param int $integer целая часть
     * @param string $fraction цифры дробной части
     *
     * @return string дробное число прописью без знака
     */
    #[\Override]
    protected function decimalWords(int $integer, string $fraction): string
    {
        $words = [$this->spell($integer), $this->word('comma')];
        $zeros = \strlen($fraction) - \strlen(ltrim($fraction, '0'));

        for ($i = 0; $i < $zeros; $i++) {
            $words[] = $this->word('zero');
        }

        $value = (int) $fraction;

        if ($value > 0) {
            $words[] = $this->spell($value);
        }

        return implode(' ', $words);
    }

    /**
     * Тройка с её разрядом: «deux cent mille», «un million», «deux cents».
     *
     * «vingts»/«cents» сохраняют «s» в конце числа и перед существительными
     * million/milliard, но теряют его перед числительным mille.
     *
     * @param int $group тройка цифр (1–999)
     * @param int $scale индекс разряда (0 — младшая тройка)
     * @param Gender $gender род согласования (применяется только к младшей тройке)
     *
     * @return string тройка с разрядом прописью
     */
    private function groupWords(int $group, int $scale, Gender $gender): string
    {
        if ($scale === 0) {
            return $this->triple($group, true, $gender);
        }

        if ($scale === 1) {
            $thousand = $this->word('thousand');

            return $group === 1 ? $thousand : $this->triple($group, false, Gender::Masculine) . ' ' . $thousand;
        }

        /** @var array<int, array{singular: string, plural: string}> $scales */
        $scales = $this->data['scales'];
        $info = $scales[$scale];
        $name = $group === 1 ? $info['singular'] : $info['plural'];

        return $this->triple($group, true, Gender::Masculine) . ' ' . $name;
    }

    /**
     * Тройка цифр прописью: «deux cent quarante-cinq».
     *
     * @param int $group тройка цифр (1–999)
     * @param bool $allowS допустимо ли конечное «s» («deux cents», «quatre-vingts»)
     * @param Gender $gender род согласования конечной единицы
     *
     * @return string тройка прописью
     */
    private function triple(int $group, bool $allowS, Gender $gender): string
    {
        $words = [];
        $hundreds = intdiv($group, 100);
        $rest = $group % 100;
        $hundred = $this->word('hundred');

        if ($hundreds === 1) {
            $words[] = $hundred;
        }

        if ($hundreds > 1) {
            $plural = $rest === 0 && $allowS ? 's' : '';
            $words[] = $this->wordMap('units')[$hundreds] . ' ' . $hundred . $plural;
        }

        if ($rest > 0) {
            $words[] = $this->tens($rest, $allowS, $gender);
        }

        return implode(' ', $words);
    }

    /**
     * Число 1–99 прописью с двадцатеричными 70/80/90 и связкой «et».
     *
     * @param int $number число 1–99
     * @param bool $allowS допустимо ли «quatre-vingts»
     * @param Gender $gender род согласования единицы
     *
     * @return string число прописью
     */
    private function tens(int $number, bool $allowS, Gender $gender): string
    {
        if ($number < 10) {
            return $this->unit($number, $gender);
        }

        if ($number < 20) {
            return $this->wordMap('teens')[$number];
        }

        if ($number < 70) {
            return $this->regularTens($number, $gender);
        }

        if ($number < 80) {
            $sixty = $this->wordMap('tens')[6];

            return $number === 71
                ? $sixty . ' et ' . $this->wordMap('teens')[11]
                : $sixty . '-' . $this->wordMap('teens')[$number - 60];
        }

        $eighty = $this->wordMap('tens')[8];

        if ($number === 80) {
            return $eighty . ($allowS ? 's' : '');
        }

        $tail = $number - 80;
        $word = $tail < 10 ? $this->unit($tail, $gender) : $this->wordMap('teens')[$tail];

        return $eighty . '-' . $word;
    }

    /**
     * Регулярные десятки 20–69: «vingt et un», «quarante-deux».
     *
     * @param int $number число 20–69
     * @param Gender $gender род согласования единицы
     *
     * @return string число прописью
     */
    private function regularTens(int $number, Gender $gender): string
    {
        $tens = $this->wordMap('tens')[intdiv($number, 10)];
        $unit = $number % 10;

        if ($unit === 0) {
            return $tens;
        }

        if ($unit === 1) {
            return $tens . ' et ' . $this->unit(1, $gender);
        }

        return $tens . '-' . $this->wordMap('units')[$unit];
    }

    /**
     * Единица с учётом рода: «un»/«une».
     *
     * @param int $unit цифра единиц (1–9)
     * @param Gender $gender род согласования
     *
     * @return string единица прописью
     */
    private function unit(int $unit, Gender $gender): string
    {
        if ($unit === 1 && $gender === Gender::Feminine) {
            return $this->word('one_feminine');
        }

        return $this->wordMap('units')[$unit];
    }
}
