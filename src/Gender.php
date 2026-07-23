<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary;

/**
 * Грамматический род и пол.
 *
 * Для существительных значение читается как род, для имён и фамилий —
 * как пол носителя. Common — слова общего рода («сирота», «коллега»)
 * и имена-унисекс (Саша, Женя).
 */
enum Gender: string
{
    /** Мужской род/пол. */
    case Masculine = 'm';

    /** Женский род/пол. */
    case Feminine = 'f';

    /** Средний род (только для существительных). */
    case Neuter = 'n';

    /** Общий род: слово или имя применимо к обоим полам. */
    case Common = 'c';

    /**
     * Род из односимвольного кода словарных данных.
     *
     * @param string $code односимвольный код рода («m», «f», «n», «c»)
     */
    public static function fromCode(string $code): self
    {
        return self::from($code);
    }

    /**
     * Применим ли род к мужскому полу (Masculine или Common).
     *
     * @return bool Применим ли род к мужскому полу (Masculine или Common)
     */
    public function coversMasculine(): bool
    {
        return $this === self::Masculine || $this === self::Common;
    }

    /**
     * Применим ли род к женскому полу (Feminine или Common).
     *
     * @return bool Применим ли род к женскому полу (Feminine или Common)
     */
    public function coversFeminine(): bool
    {
        return $this === self::Feminine || $this === self::Common;
    }
}
