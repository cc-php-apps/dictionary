<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Speller;

use CloudCastle\Dictionary\Gender;

/**
 * Испанские числительные (длинная шкала): группы по шесть цифр, 10⁹ —
 * «mil millones»; слитные 16–29 (veintiuno), связка «y» от 31; cien/ciento;
 * нерегулярные сотни (quinientos); апокопа uno → un / veintiuno → veintiún
 * перед разрядами; женские формы (una, doscientas).
 */
final class SpanishSpeller extends AbstractSpeller
{
    /** Самостоятельная единица: «uno»/«una» по роду. */
    private const STYLE_PLAIN = 0;

    /** Апокопа перед разрядом: «un (millón)», «veintiún (mil)». */
    private const STYLE_APOCOPE = 1;

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function spell(int $number, Gender $gender = Gender::Masculine): string
    {
        if ($number === 0) {
            return $this->word('zero');
        }

        $groups = $this->groupsBy($number, 1_000_000);
        $last = \count($groups) - 1;
        $words = str_starts_with((string) $number, '-') ? [$this->word('minus')] : [];

        foreach ($groups as $index => $group) {
            if ($group === 0) {
                continue;
            }

            $scale = $last - $index;
            $words[] = $scale === 0
                ? $this->subMillion($group, $gender, self::STYLE_PLAIN)
                : $this->scaleWords($group, $scale);
        }

        return implode(' ', $words);
    }

    /**
     * Дробная часть числом с озвучиванием ведущих нулей:
     * «tres coma cero cinco» для «3,05».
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
     * Группа разряда длинной шкалы: «un millón», «dos mil millones».
     *
     * @param int $group группа из шести цифр (1–999999)
     * @param int $scale индекс разряда (1 — миллионы, 2 — биллионы, …)
     *
     * @return string группа с согласованным словом разряда
     */
    private function scaleWords(int $group, int $scale): string
    {
        /** @var array<int, array{singular: string, plural: string}> $scales */
        $scales = $this->data['scales'];
        $info = $scales[$scale];

        if ($group === 1) {
            return $this->word('one_apocope') . ' ' . $info['singular'];
        }

        return $this->subMillion($group, Gender::Masculine, self::STYLE_APOCOPE) . ' ' . $info['plural'];
    }

    /**
     * Число 1–999999 прописью: тысячи и остаток («veintiún mil uno»).
     *
     * @param int $number число 1–999999
     * @param Gender $gender род согласования
     * @param int $style стиль конечной единицы (STYLE_*)
     *
     * @return string число прописью
     */
    private function subMillion(int $number, Gender $gender, int $style): string
    {
        $thousands = intdiv($number, 1000);
        $rest = $number % 1000;
        $words = [];

        if ($thousands === 1) {
            $words[] = $this->word('thousand');
        }

        if ($thousands > 1) {
            $words[] = $this->triple($thousands, $gender, self::STYLE_APOCOPE) . ' ' . $this->word('thousand');
        }

        if ($rest > 0) {
            $words[] = $this->triple($rest, $gender, $style);
        }

        return implode(' ', $words);
    }

    /**
     * Тройка цифр прописью: «novecientos noventa y nueve».
     *
     * @param int $group тройка цифр (1–999)
     * @param Gender $gender род согласования
     * @param int $style стиль конечной единицы (STYLE_*)
     *
     * @return string тройка прописью
     */
    private function triple(int $group, Gender $gender, int $style): string
    {
        if ($group === 100) {
            return $this->word('hundred_exact');
        }

        $words = [];
        $hundreds = intdiv($group, 100);
        $rest = $group % 100;

        if ($hundreds > 0) {
            $words[] = $this->hundredWord($hundreds, $gender);
        }

        if ($rest > 0) {
            $words[] = $this->tens($rest, $gender, $style);
        }

        return implode(' ', $words);
    }

    /**
     * Сотня с согласованием рода: «doscientos» → «doscientas».
     *
     * @param int $hundreds цифра сотен (1–9)
     * @param Gender $gender род согласования
     *
     * @return string сотня прописью
     */
    private function hundredWord(int $hundreds, Gender $gender): string
    {
        $word = $this->wordMap('hundreds')[$hundreds];

        if ($gender === Gender::Feminine) {
            // суффикс «-os» → «-as»: doscientos → doscientas
            return substr($word, 0, -2) . 'as';
        }

        return $word;
    }

    /**
     * Число 1–99 прописью: слитные 16–29, связка «y» от 31.
     *
     * @param int $number число 1–99
     * @param Gender $gender род согласования
     * @param int $style стиль конечной единицы (STYLE_*)
     *
     * @return string число прописью
     */
    private function tens(int $number, Gender $gender, int $style): string
    {
        if ($number < 10) {
            return $this->unit($number, $gender, $style);
        }

        if ($number < 20) {
            return $this->wordMap('teens')[$number];
        }

        if ($number === 20) {
            return $this->wordMap('tens')[2];
        }

        if ($number < 30) {
            return $this->twenty($number, $gender, $style);
        }

        $tens = $this->wordMap('tens')[intdiv($number, 10)];
        $unit = $number % 10;

        return $unit === 0 ? $tens : $tens . ' y ' . $this->unit($unit, $gender, $style);
    }

    /**
     * Слитные 21–29 с формами рода и апокопы: «veintiuna», «veintiún».
     *
     * @param int $number число 21–29
     * @param Gender $gender род согласования
     * @param int $style стиль конечной единицы (STYLE_*)
     *
     * @return string число прописью
     */
    private function twenty(int $number, Gender $gender, int $style): string
    {
        $word = $this->wordMap('twenties')[$number];

        if ($number !== 21) {
            return $word;
        }

        if ($style === self::STYLE_APOCOPE) {
            // суффикс «-uno» → «-ún»: veintiuno → veintiún
            return substr($word, 0, -3) . 'ún';
        }

        if ($gender === Gender::Feminine) {
            // суффикс «-uno» → «-una»: veintiuno → veintiuna
            return substr($word, 0, -3) . 'una';
        }

        return $word;
    }

    /**
     * Единица с формами рода и апокопы: «uno»/«una»/«un».
     *
     * @param int $unit цифра единиц (1–9)
     * @param Gender $gender род согласования
     * @param int $style стиль конечной единицы (STYLE_*)
     *
     * @return string единица прописью
     */
    private function unit(int $unit, Gender $gender, int $style): string
    {
        if ($unit !== 1) {
            return $this->wordMap('units')[$unit];
        }

        if ($style === self::STYLE_APOCOPE) {
            return $this->word('one_apocope');
        }

        if ($gender === Gender::Feminine) {
            return $this->word('one_feminine');
        }

        return $this->wordMap('units')[1];
    }
}
