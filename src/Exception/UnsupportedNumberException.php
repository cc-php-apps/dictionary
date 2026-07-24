<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Exception;

use InvalidArgumentException;

/**
 * Число не может быть записано прописью: неверный формат строки
 * или дробная часть длиннее поддерживаемой словарём данных.
 */
final class UnsupportedNumberException extends InvalidArgumentException implements DictionaryExceptionInterface
{
    /**
     * Строка не является десятичным числом ожидаемого формата.
     *
     * @param string $number исходная строка числа
     */
    public static function malformed(string $number): self
    {
        return new self(sprintf('Строка «%s» не является десятичным числом.', $number));
    }

    /**
     * Дробная часть длиннее поддерживаемой данными языка.
     *
     * @param string $number исходная строка числа
     * @param int $maxDigits максимально поддерживаемое число знаков дробной части
     */
    public static function fractionTooLong(string $number, int $maxDigits): self
    {
        return new self(sprintf(
            'Дробная часть числа «%s» длиннее %d знаков, поддерживаемых словарём.',
            $number,
            $maxDigits,
        ));
    }
}
