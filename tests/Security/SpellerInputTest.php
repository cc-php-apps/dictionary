<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Security;

use CloudCastle\Dictionary\Exception\UnknownDictionaryException;
use CloudCastle\Dictionary\Exception\UnsupportedNumberException;
use CloudCastle\Dictionary\Speller\AbstractSpeller;
use CloudCastle\Dictionary\Speller\NumberSpeller;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Ввод спеллера: код языка проходит строгий формат ISO 639 до обращения
 * к файловой системе, произвольные строки чисел отклоняются без побочных
 * эффектов.
 */
#[CoversClass(NumberSpeller::class)]
#[CoversClass(AbstractSpeller::class)]
#[CoversClass(UnsupportedNumberException::class)]
final class SpellerInputTest extends TestCase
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

        yield 'обход с валидным хвостом' => ['a/../../data/ru'];

        yield 'обход с валидным началом' => ['ru/../en'];

        yield 'протокол-обёртка' => ['php://filter'];
    }

    #[DataProvider('hostileLanguages')]
    public function testHostileLanguageIsRejected(string $language): void
    {
        $this->expectException(UnknownDictionaryException::class);

        NumberSpeller::for($language);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function hostileNumbers(): iterable
    {
        yield 'html' => ['<b>1.5</b>'];

        yield 'форматная строка' => ['%d.%s'];

        yield 'null-байт' => ["1.5\0"];

        yield 'перевод строки' => ["1.5\n"];

        yield 'юникод-цифры' => ['١.٥'];

        yield 'шестнадцатеричное' => ['0x1A.5'];

        yield 'очень длинная строка' => [str_repeat('9', 10000)];
    }

    #[DataProvider('hostileNumbers')]
    public function testHostileNumberStringIsRejected(string $number): void
    {
        $this->expectException(UnsupportedNumberException::class);

        NumberSpeller::for('ru')->spellDecimal($number);
    }
}
