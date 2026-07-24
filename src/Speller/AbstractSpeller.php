<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Speller;

use CloudCastle\Dictionary\Exception\UnsupportedNumberException;

/**
 * Общая механика записи чисел прописью: работа с цифрами через строку
 * (безопасно для PHP_INT_MIN), разбор десятичной строки, доступ к данным.
 *
 * Языковые различия (порядок слов, склейка, согласование) — в наследниках.
 */
abstract class AbstractSpeller implements SpellerInterface
{
    /**
     * @param array<string, mixed> $data словарь числительных языка из `data/<язык>/numeral.php`
     */
    public function __construct(protected readonly array $data)
    {
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    final public function spellDecimal(string $number): string
    {
        // \z, а не $: доллар допускает завершающий перевод строки
        if (preg_match('/^(-?)(\d+)[.,](\d+)\z/', $number, $found) !== 1) {
            throw UnsupportedNumberException::malformed($number);
        }

        $integer = ltrim($found[2], '0');
        $integer = $integer === '' ? '0' : $integer;

        if ($integer !== (string) (int) $integer) {
            throw UnsupportedNumberException::malformed($number);
        }

        $words = $this->decimalWords((int) $integer, $found[3]);

        return $found[1] === '' ? $words : $this->word('minus') . ' ' . $words;
    }

    /**
     * Дробное число прописью без знака: целая и дробная части по нормам языка.
     *
     * @param int $integer целая часть (неотрицательная)
     * @param string $fraction цифры дробной части (с ведущими нулями)
     *
     * @return string число прописью без знака
     */
    abstract protected function decimalWords(int $integer, string $fraction): string;

    /**
     * Тройки цифр числа от старших к младшим (без знака).
     *
     * @param int $number исходное целое
     *
     * @return list<int> тройки цифр, старшие первыми
     */
    final protected function groups(int $number): array
    {
        return $this->groupsBy($number, 1000);
    }

    /**
     * Группы цифр числа по делителю разряда от старших к младшим (без знака).
     *
     * Чисто целочисленная арифметика: модуль каждой группы не превышает
     * делителя, поэтому abs() безопасен и для PHP_INT_MIN, а лишние
     * ведущие нулевые группы не образуются.
     *
     * @param int $number исходное целое
     * @param positive-int $divisor делитель разряда (1000 — тройки, 1000000 — шестёрки)
     *
     * @return list<int> группы цифр, старшие первыми
     */
    final protected function groupsBy(int $number, int $divisor): array
    {
        if ($number === 0) {
            return [0];
        }

        $groups = [];

        for ($rest = $number; $rest !== 0; $rest = intdiv($rest, $divisor)) {
            $groups[] = abs($rest % $divisor);
        }

        return array_reverse($groups);
    }

    /**
     * Строковое значение словаря данных по ключу.
     *
     * @param string $key ключ раздела данных («minus», «zero», …)
     *
     * @return string слово из данных языка
     */
    final protected function word(string $key): string
    {
        /** @var string $value */
        $value = $this->data[$key];

        return $value;
    }

    /**
     * Карта слов словаря данных по ключу.
     *
     * @param string $key ключ раздела данных («units», «teens», …)
     *
     * @return array<int|string, string> карта слов из данных языка
     */
    final protected function wordMap(string $key): array
    {
        /** @var array<int|string, string> $value */
        $value = $this->data[$key];

        return $value;
    }

    /**
     * Дробная часть по одной цифре: «one four», «eins vier».
     *
     * @param string $fraction цифры дробной части
     * @param string $zero слово нуля
     * @param string $one слово единицы (в немецком «eins», не «ein»)
     *
     * @return string цифры дробной части словами через пробел
     */
    final protected function digitByDigit(string $fraction, string $zero, string $one): string
    {
        $units = $this->wordMap('units');
        $words = [];

        foreach (str_split($fraction) as $digit) {
            $number = (int) $digit;
            $words[] = match ($number) {
                0 => $zero,
                1 => $one,
                default => $units[$number],
            };
        }

        return implode(' ', $words);
    }
}
