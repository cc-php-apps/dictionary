<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Exception;

use RuntimeException;

/**
 * Запрошен словарь, которого нет в поставке пакета.
 */
final class UnknownDictionaryException extends RuntimeException implements DictionaryExceptionInterface
{
    /**
     * Нет данных для пары «язык × класс слова».
     */
    public static function missing(string $language, string $wordClass): self
    {
        return new self(\sprintf(
            'Словарь «%s/%s» не входит в поставку пакета. Доступные словари: Dictionary::available().',
            $language,
            $wordClass,
        ));
    }
}
