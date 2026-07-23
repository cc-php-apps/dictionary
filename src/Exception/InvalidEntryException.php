<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Exception;

use InvalidArgumentException;

/**
 * Некорректная словарная запись.
 */
final class InvalidEntryException extends InvalidArgumentException implements DictionaryExceptionInterface
{
    /**
     * Пустая лемма недопустима.
     */
    public static function emptyLemma(): self
    {
        return new self('Лемма словарной записи не может быть пустой строкой.');
    }

    /**
     * Дубликат леммы при построении словаря.
     *
     * @param string $lemma повторяющаяся лемма
     */
    public static function duplicateLemma(string $lemma): self
    {
        return new self(\sprintf('Лемма «%s» уже присутствует в словаре.', $lemma));
    }
}
