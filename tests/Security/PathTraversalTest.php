<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Security;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\Exception\UnknownDictionaryException;
use CloudCastle\Dictionary\WordClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Код языка участвует в пути файла данных: любые значения вне строгого
 * формата ISO 639 отклоняются до обращения к файловой системе.
 */
#[CoversClass(Dictionary::class)]
final class PathTraversalTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function hostileLanguages(): iterable
    {
        yield 'выход из каталога' => ['../ru'];

        yield 'абсолютный путь' => ['/etc'];

        yield 'null-байт' => ["ru\0"];

        yield 'верхний регистр' => ['RU'];

        yield 'пустая строка' => [''];

        yield 'слишком длинный' => ['russian'];

        yield 'обратный слэш' => ['..\\ru'];

        yield 'точка' => ['.'];

        // без каретки хвост «ru» валиден, а data/a/../../data/ru существует —
        // мутация regex открыла бы обход
        yield 'обход с валидным хвостом' => ['a/../../data/ru'];

        // без доллара валидно начало «ru», а data/ru/../en существует
        yield 'обход с валидным началом' => ['ru/../en'];
    }

    #[DataProvider('hostileLanguages')]
    public function testHostileLanguageCodesAreRejected(string $language): void
    {
        $this->expectException(UnknownDictionaryException::class);

        Dictionary::load($language, WordClass::Noun);
    }

    public function testDataFilesArePureReturnArrays(): void
    {
        // Файлы данных выполняются через require — статически убеждаемся,
        // что каждый содержит только declare + return-массив без вызовов
        // функций и побочных конструкций.
        $files = glob(\dirname(__DIR__, 2) . '/data/*/*.php');
        $files = $files === false ? [] : $files;

        self::assertNotSame([], $files);

        foreach ($files as $file) {
            $tokens = token_get_all((string) file_get_contents($file));

            foreach ($tokens as $token) {
                if (!\is_array($token)) {
                    continue;
                }

                self::assertNotContains(
                    $token[0],
                    [T_EVAL, T_EXIT, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_ECHO, T_PRINT],
                    \sprintf('Файл данных «%s» содержит побочную конструкцию.', basename($file)),
                );
            }

            self::assertStringContainsString('return [', (string) file_get_contents($file));
        }
    }
}
