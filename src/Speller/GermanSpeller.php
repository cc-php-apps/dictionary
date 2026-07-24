<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Speller;

use CloudCastle\Dictionary\Gender;

/**
 * Немецкие числительные: слитное написание до миллиона
 * («einhundertdreiundzwanzigtausend»), обратный порядок единиц и десятков
 * («einundzwanzig»), раздельные разряды длинной шкалы с согласованием
 * («eine Million», «zwei Millionen»).
 */
final class GermanSpeller extends AbstractSpeller
{
    /** Единица внутри склейки: «ein(hundert)», «ein(tausend)». */
    private const STYLE_ATTACHED = 0;

    /** Единица в конце числа: «(einhundert)eins». */
    private const STYLE_FINAL = 1;

    /** Единица перед словом разряда: «eine (Million)». */
    private const STYLE_SCALE = 2;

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
        $joined = '';

        foreach ($groups as $index => $group) {
            if ($group === 0) {
                continue;
            }

            $scale = $last - $index;

            if ($scale >= 2) {
                $words[] = $this->scaleWords($group, $scale);

                continue;
            }

            $joined .= $this->triple($group, $scale === 1 ? self::STYLE_ATTACHED : self::STYLE_FINAL);
            $joined .= $scale === 1 ? $this->word('thousand') : '';
        }

        if ($joined !== '') {
            $words[] = $joined;
        }

        return implode(' ', $words);
    }

    /**
     * Дробная часть по цифрам: «drei Komma eins vier».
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
            $this->word('comma'),
            $this->digitByDigit($fraction, $this->word('zero'), $this->word('one_standalone')),
        ]);
    }

    /**
     * Группа разряда длинной шкалы: «eine Million», «zwei Millionen».
     *
     * @param int $group тройка цифр разряда (1–999)
     * @param int $scale индекс разряда (2 — миллионы, 3 — миллиарды, …)
     *
     * @return string группа с согласованным словом разряда
     */
    private function scaleWords(int $group, int $scale): string
    {
        /** @var array<int, array{singular: string, plural: string}> $scales */
        $scales = $this->data['scales'];
        $info = $scales[$scale];
        $name = $group === 1 ? $info['singular'] : $info['plural'];

        return $this->triple($group, self::STYLE_SCALE) . ' ' . $name;
    }

    /**
     * Тройка цифр одним слитным словом: «vierhundertsechsundfünfzig».
     *
     * @param int $group тройка цифр (1–999)
     * @param int $style стиль конечной единицы (STYLE_*)
     *
     * @return string тройка прописью (склейка без пробелов)
     */
    private function triple(int $group, int $style): string
    {
        $hundreds = intdiv($group, 100);
        $rest = $group % 100;
        $head = $hundreds > 0 ? $this->wordMap('units')[$hundreds] . $this->word('hundred') : '';

        if ($rest === 0) {
            return $head;
        }

        return $head . $this->tens($rest, $style);
    }

    /**
     * Число 1–99 слитно: единицы перед десятками («einundzwanzig»).
     *
     * @param int $number число 1–99
     * @param int $style стиль конечной единицы (STYLE_*)
     *
     * @return string число прописью (склейка без пробелов)
     */
    private function tens(int $number, int $style): string
    {
        if ($number === 1) {
            return match ($style) {
                self::STYLE_FINAL => $this->word('one_standalone'),
                self::STYLE_SCALE => $this->word('one_feminine'),
                default => $this->wordMap('units')[1],
            };
        }

        if ($number < 10) {
            return $this->wordMap('units')[$number];
        }

        if ($number < 20) {
            return $this->wordMap('teens')[$number];
        }

        $tens = $this->wordMap('tens')[intdiv($number, 10)];
        $unit = $number % 10;

        return $unit === 0 ? $tens : $this->wordMap('units')[$unit] . 'und' . $tens;
    }
}
