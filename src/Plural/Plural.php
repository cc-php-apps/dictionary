<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Plural;

/**
 * Правила множественного числа CLDR для языков поставки пакета.
 *
 * Определяют категорию количества ({@see PluralCategory}) и ключи словоформ,
 * согласованных с числом, — основу метода `Dictionary::agree()`.
 */
final class Plural
{
    /**
     * Статический справочник: экземпляры не создаются.
     *
     * @psalm-suppress UnusedConstructor приватный конструктор намеренно не вызывается
     *
     * @codeCoverageIgnore
     */
    private function __construct()
    {
    }

    /**
     * Категория множественного числа для целого количества по CLDR.
     *
     * Знак не влияет: категория считается от модуля числа.
     *
     * @param string $language код языка («ru», «en», «de», «fr», «es»)
     * @param int $number количество
     *
     * @return ?PluralCategory категория либо null для неподдерживаемого языка
     */
    public static function categoryOf(string $language, int $number): ?PluralCategory
    {
        return match ($language) {
            'ru' => self::russian($number),
            'en', 'de', 'es' => self::oneOrOther($number),
            'fr' => self::french($number),
            default => null,
        };
    }

    /**
     * Ключи словоформ, согласованных с числом, в порядке приоритета.
     *
     * Для русского Many сначала счётная форма «cnt» («пять человек»),
     * затем родительный множественного «gen:pl» («пять яблок»).
     *
     * @param string $language код языка
     * @param int $number количество
     *
     * @return list<string> ключи форм по приоритету; пуст для неподдерживаемого языка
     */
    public static function formKeys(string $language, int $number): array
    {
        return match (self::categoryOf($language, $number)) {
            PluralCategory::One => ['nom:sg'],
            PluralCategory::Few => ['gen:sg'],
            PluralCategory::Many => ['cnt', 'gen:pl'],
            PluralCategory::Other => ['nom:pl'],
            null => [],
        };
    }

    /**
     * Коды языков с поддержкой правил множественного числа.
     *
     * @return list<string> отсортированные коды языков
     */
    public static function languages(): array
    {
        return ['de', 'en', 'es', 'fr', 'ru'];
    }

    /**
     * Русские правила: one (21), few (2–4, 22–24), many (0, 5–20, 11–14).
     *
     * @param int $number количество
     */
    private static function russian(int $number): PluralCategory
    {
        $tail = abs($number % 100);

        if ($tail >= 11 && $tail <= 14) {
            return PluralCategory::Many;
        }

        return match ($tail % 10) {
            1 => PluralCategory::One,
            2, 3, 4 => PluralCategory::Few,
            default => PluralCategory::Many,
        };
    }

    /**
     * Правила en/de/es: one ровно для ±1, иначе other.
     *
     * @param int $number количество
     */
    private static function oneOrOther(int $number): PluralCategory
    {
        return abs($number) === 1 ? PluralCategory::One : PluralCategory::Other;
    }

    /**
     * Французские правила: one для 0 и ±1, иначе other.
     *
     * @param int $number количество
     */
    private static function french(int $number): PluralCategory
    {
        return abs($number) <= 1 ? PluralCategory::One : PluralCategory::Other;
    }
}
