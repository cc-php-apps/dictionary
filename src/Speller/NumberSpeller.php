<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Speller;

use CloudCastle\Dictionary\Exception\UnknownDictionaryException;

/**
 * Фабрика спеллеров чисел: `NumberSpeller::for('ru')->spell(123)`.
 *
 * Спеллеры создаются лениво и кэшируются на процесс; данные числительных
 * загружаются из PHP-файлов `data/<язык>/numeral.php` (дружелюбно к opcache).
 * Путь к данным строится только из ключей фиксированной карты языков —
 * пользовательский ввод в путь не попадает.
 */
final class NumberSpeller
{
    /** Коды поддерживаемых языков (отсортированы). */
    private const LANGUAGES = ['de', 'en', 'es', 'fr', 'ru'];

    /**
     * Кэш созданных спеллеров на процесс.
     *
     * @var array<string, SpellerInterface>
     */
    private static array $loaded = [];

    /**
     * Статическая фабрика: экземпляры не создаются.
     *
     * @psalm-suppress UnusedConstructor приватный конструктор намеренно не вызывается
     *
     * @codeCoverageIgnore
     */
    private function __construct()
    {
    }

    /**
     * Спеллер чисел для языка (лениво, с кэшем на процесс).
     *
     * @param string $language код языка («ru», «en», «de», «fr», «es»)
     *
     * @throws UnknownDictionaryException если язык не поддерживается
     */
    public static function for(string $language): SpellerInterface
    {
        if (isset(self::$loaded[$language])) {
            return self::$loaded[$language];
        }

        // Код языка попадает в путь файла данных: строгий формат ISO 639
        // (2–3 строчные буквы) исключает выход за пределы каталога data/.
        if (preg_match('/^[a-z]{2,3}$/', $language) !== 1) {
            throw UnknownDictionaryException::missing($language, 'numeral');
        }

        $path = self::dataPath($language);

        if (!is_file($path)) {
            throw UnknownDictionaryException::missing($language, 'numeral');
        }

        /** @var array<string, mixed> $data */
        $data = require $path;

        return self::$loaded[$language] = match ($language) {
            'de' => new GermanSpeller($data),
            'en' => new EnglishSpeller($data),
            'es' => new SpanishSpeller($data),
            'fr' => new FrenchSpeller($data),
            default => new RussianSpeller($data),
        };
    }

    /**
     * Коды языков, для которых доступна запись чисел прописью.
     *
     * @return list<string> отсортированные коды языков
     */
    public static function available(): array
    {
        return self::LANGUAGES;
    }

    /**
     * Путь к файлу данных числительных языка.
     *
     * @param string $language код языка из фиксированного списка LANGUAGES
     */
    private static function dataPath(string $language): string
    {
        return \dirname(__DIR__, 2) . '/data/' . $language . '/numeral.php';
    }
}
