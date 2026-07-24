<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Speller;

use CloudCastle\Dictionary\Exception\UnsupportedNumberException;
use CloudCastle\Dictionary\Gender;

/**
 * Русские числительные: род единиц (один/одна/одно), три счётные формы
 * разрядов (тысяча/тысячи/тысяч), классическая запись дробей
 * («три целых четырнадцать сотых»).
 */
final class RussianSpeller extends AbstractSpeller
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
            $words[] = $this->triple($group, $this->groupGender($scale, $gender));

            if ($scale > 0) {
                $words[] = $this->countForm($this->scaleForms($scale), $group);
            }
        }

        return implode(' ', $words);
    }

    /**
     * Дробь по классической норме: «целая/целых» + именование дольного разряда.
     *
     * @param int $integer целая часть
     * @param string $fraction цифры дробной части
     *
     * @return string дробное число прописью без знака
     */
    #[\Override]
    protected function decimalWords(int $integer, string $fraction): string
    {
        /** @var array<int, list<string>> $names */
        $names = $this->data['fraction'];
        $digits = \strlen($fraction);

        if (!isset($names[$digits])) {
            $original = $integer . '.' . $fraction;

            // ключи разделов дробей непрерывны с единицы: максимум равен размеру
            throw UnsupportedNumberException::fractionTooLong($original, \count($names));
        }

        /** @var list<string> $whole */
        $whole = $this->data['integer'];
        $value = (int) $fraction;

        return implode(' ', [
            $this->spell($integer, Gender::Feminine),
            $this->countForm($whole, $integer),
            $this->spell($value, Gender::Feminine),
            $this->countForm($names[$digits], $value),
        ]);
    }

    /**
     * Тройка цифр прописью: сотни, десятки, единицы с учётом рода.
     *
     * @param int $group тройка цифр (1–999)
     * @param Gender $gender род согласования единиц
     *
     * @return string тройка прописью
     */
    private function triple(int $group, Gender $gender): string
    {
        $words = [];
        $hundreds = intdiv($group, 100);
        $rest = $group % 100;

        if ($hundreds > 0) {
            $words[] = $this->wordMap('hundreds')[$hundreds];
        }

        if ($rest >= 10 && $rest <= 19) {
            $words[] = $this->wordMap('teens')[$rest];

            return implode(' ', $words);
        }

        if ($rest >= 20) {
            $words[] = $this->wordMap('tens')[intdiv($rest, 10)];
        }

        $unit = $rest % 10;

        if ($unit > 0) {
            $words[] = $this->unit($unit, $gender);
        }

        return implode(' ', $words);
    }

    /**
     * Единица с учётом рода: «один»/«одна»/«одно», «два»/«две».
     *
     * @param int $unit цифра единиц (1–9)
     * @param Gender $gender род согласования
     *
     * @return string единица прописью
     */
    private function unit(int $unit, Gender $gender): string
    {
        $byGender = match ($gender) {
            Gender::Feminine => $this->wordMap('units_fem'),
            Gender::Neuter => $this->wordMap('units_neut'),
            default => [],
        };

        return $byGender[$unit] ?? $this->wordMap('units')[$unit];
    }

    /**
     * Род согласования единиц тройки: младшая — по запросу, разряды — из данных.
     *
     * @param int $scale индекс разряда (0 — младшая тройка)
     * @param Gender $requested род, запрошенный вызывающим
     *
     * @return Gender род согласования единиц тройки
     */
    private function groupGender(int $scale, Gender $requested): Gender
    {
        if ($scale === 0) {
            return $requested;
        }

        /** @var array<int, array{gender: string}> $scales */
        $scales = $this->data['scales'];

        return Gender::fromCode($scales[$scale]['gender']);
    }

    /**
     * Счётные формы разряда (одна/две-четыре/пять и более).
     *
     * @param int $scale индекс разряда (1 — тысячи, 2 — миллионы, …)
     *
     * @return list<string> три счётные формы разряда
     */
    private function scaleForms(int $scale): array
    {
        /** @var array<int, array{forms: list<string>}> $scales */
        $scales = $this->data['scales'];

        return $scales[$scale]['forms'];
    }

    /**
     * Счётная форма по числу: 1 → первая, 2–4 → вторая, прочие → третья.
     *
     * Учитывает исключение 11–14 («одиннадцать тысяч», не «тысячи»).
     *
     * @param list<string> $forms три счётные формы
     * @param int $number согласуемое число
     *
     * @return string счётная форма, согласованная с числом
     */
    private function countForm(array $forms, int $number): string
    {
        $tail = $number % 100;

        if ($tail >= 11 && $tail <= 14) {
            return $forms[2];
        }

        return match ($number % 10) {
            1 => $forms[0],
            2, 3, 4 => $forms[1],
            default => $forms[2],
        };
    }
}
