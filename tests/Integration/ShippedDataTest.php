<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Integration;

use CloudCastle\Dictionary\Dictionary;
use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\WordClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Целостность поставляемых словарных данных.
 */
#[CoversClass(Dictionary::class)]
final class ShippedDataTest extends TestCase
{
    /**
     * Полный набор падежных ключей русских существительных и имён.
     */
    private const RU_NOUN_KEYS = [
        'nom:sg', 'gen:sg', 'dat:sg', 'acc:sg', 'ins:sg', 'prep:sg',
        'nom:pl', 'gen:pl', 'dat:pl', 'acc:pl', 'ins:pl', 'prep:pl',
    ];

    private const RU_NAME_KEYS = ['nom:sg', 'gen:sg', 'dat:sg', 'acc:sg', 'ins:sg', 'prep:sg'];

    /**
     * @return iterable<string, array{string, WordClass}>
     */
    public static function shipped(): iterable
    {
        yield 'ru/noun' => ['ru', WordClass::Noun];

        yield 'ru/name' => ['ru', WordClass::GivenName];

        yield 'ru/verb' => ['ru', WordClass::Verb];

        yield 'en/noun' => ['en', WordClass::Noun];

        yield 'en/verb' => ['en', WordClass::Verb];

        yield 'de/noun' => ['de', WordClass::Noun];

        yield 'de/name' => ['de', WordClass::GivenName];

        yield 'de/verb' => ['de', WordClass::Verb];

        yield 'fr/noun' => ['fr', WordClass::Noun];

        yield 'fr/name' => ['fr', WordClass::GivenName];

        yield 'fr/verb' => ['fr', WordClass::Verb];

        yield 'es/noun' => ['es', WordClass::Noun];

        yield 'es/name' => ['es', WordClass::GivenName];

        yield 'es/verb' => ['es', WordClass::Verb];
    }

    #[DataProvider('shipped')]
    public function testEveryEntryHasNonEmptyForms(string $language, WordClass $class): void
    {
        $dict = Dictionary::load($language, $class);

        self::assertGreaterThan(0, $dict->count());

        foreach ($dict->lemmas() as $lemma) {
            $entry = $dict->findByLemma($lemma);

            self::assertNotNull($entry);
            self::assertNotSame([], $entry->forms, \sprintf('У «%s» нет форм.', $lemma));

            foreach ($entry->forms as $key => $form) {
                self::assertNotSame('', $form, \sprintf('Пустая форма «%s» у «%s».', $key, $lemma));
            }
        }
    }

    public function testRussianNounsCarryAllTwelveForms(): void
    {
        $dict = Dictionary::load('ru', WordClass::Noun);

        foreach ($dict->lemmas() as $lemma) {
            $entry = $dict->findByLemma($lemma);
            self::assertNotNull($entry);

            foreach (self::RU_NOUN_KEYS as $key) {
                self::assertTrue($entry->hasForm($key), \sprintf('У «%s» нет формы «%s».', $lemma, $key));
            }

            self::assertSame($lemma, $entry->form('nom:sg'), \sprintf('nom:sg ≠ лемме у «%s».', $lemma));
        }
    }

    public function testRussianNamesCarrySixCasesAndRealGender(): void
    {
        $dict = Dictionary::load('ru', WordClass::GivenName);

        foreach ($dict->lemmas() as $lemma) {
            $entry = $dict->findByLemma($lemma);
            self::assertNotNull($entry);
            self::assertTrue($entry->animate, \sprintf('Имя «%s» должно быть одушевлённым.', $lemma));

            foreach (self::RU_NAME_KEYS as $key) {
                self::assertTrue($entry->hasForm($key), \sprintf('У имени «%s» нет формы «%s».', $lemma, $key));
            }
        }
    }

    public function testGenderDetectionByName(): void
    {
        $names = Dictionary::load('ru', WordClass::GivenName);

        self::assertSame(Gender::Masculine, $names->find('Александр')?->gender);
        self::assertSame(Gender::Feminine, $names->find('Александра')?->gender);
        self::assertSame(Gender::Common, $names->find('Саша')?->gender);
        // пол определяется и по косвенной форме
        self::assertSame(Gender::Masculine, $names->find('Петре')?->gender);
    }

    public function testEnglishIrregularPlural(): void
    {
        $nouns = Dictionary::load('en', WordClass::Noun);

        self::assertSame('children', $nouns->find('child')?->form('nom:pl'));
        self::assertSame('child', $nouns->find('children')?->lemma);
        self::assertSame('people', $nouns->find('person')?->form('nom:pl'));
    }

    public function testGermanNounsCarryFourCasesInBothNumbers(): void
    {
        $dict = Dictionary::load('de', WordClass::Noun);
        $keys = [
            'nom:sg', 'gen:sg', 'dat:sg', 'acc:sg',
            'nom:pl', 'gen:pl', 'dat:pl', 'acc:pl',
        ];

        foreach ($dict->lemmas() as $lemma) {
            $entry = $dict->findByLemma($lemma);
            self::assertNotNull($entry);

            foreach ($keys as $key) {
                self::assertTrue($entry->hasForm($key), \sprintf('У «%s» нет формы «%s».', $lemma, $key));
            }
        }

        // умлаут-плюраль и n-склонение — словарная точность
        self::assertSame('Männer', $dict->formOf('Mann', 'nom:pl'));
        self::assertSame('Namens', $dict->formOf('Name', 'gen:sg'));
        self::assertSame('Mann', $dict->find('Männern')?->lemma);
    }

    public function testLanguageParityWithInflector(): void
    {
        // словарь покрывает все языки inflector: ru, en, de, fr, es
        $available = Dictionary::available();
        $languages = array_unique(array_map(
            static fn (string $pair): string => explode('/', $pair)[0],
            $available,
        ));

        sort($languages);
        self::assertSame(['de', 'en', 'es', 'fr', 'ru'], $languages);
    }

    public function testFrenchAndSpanishIrregularPlurals(): void
    {
        $fr = Dictionary::load('fr', WordClass::Noun);
        $es = Dictionary::load('es', WordClass::Noun);

        self::assertSame('journaux', $fr->formOf('journal', 'nom:pl'));
        self::assertSame('yeux', $fr->formOf('œil', 'nom:pl'));
        self::assertSame('œil', $fr->find('yeux')?->lemma);
        self::assertSame('regímenes', $es->formOf('régimen', 'nom:pl'));
        // род неочевидных слов: la mano, el día
        self::assertSame(Gender::Feminine, $es->find('mano')?->gender);
        self::assertSame(Gender::Masculine, $es->find('día')?->gender);
    }

    public function testGermanFrenchSpanishVerbs(): void
    {
        self::assertSame('gewesen', Dictionary::load('de', WordClass::Verb)->formOf('sein', 'part'));
        self::assertSame('été', Dictionary::load('fr', WordClass::Verb)->formOf('être', 'part'));
        self::assertSame('hecho', Dictionary::load('es', WordClass::Verb)->formOf('hacer', 'part'));
    }

    public function testUnisexNamesAcrossLanguages(): void
    {
        self::assertSame(Gender::Common, Dictionary::load('de', WordClass::GivenName)->find('Kim')?->gender);
        self::assertSame(Gender::Common, Dictionary::load('fr', WordClass::GivenName)->find('Camille')?->gender);
        self::assertSame(Gender::Common, Dictionary::load('es', WordClass::GivenName)->find('Guadalupe')?->gender);
    }

    public function testCountFormOverridesGenitivePlural(): void
    {
        $nouns = Dictionary::load('ru', WordClass::Noun);

        // особая счётная форма: «пять человек», а не «пять людей»
        self::assertSame('человек', $nouns->formOf('человек', 'cnt'));
        // у слов без особой формы ключа cnt нет — потребитель падает на gen:pl
        self::assertNull($nouns->formOf('год', 'cnt'));
        self::assertSame('лет', $nouns->formOf('год', 'gen:pl'));
    }

    public function testRussianFleetingVowelNouns(): void
    {
        $nouns = Dictionary::load('ru', WordClass::Noun);

        // Беглая «о»/«е» выпадает в косвенных падежах единственного числа.
        self::assertSame('угла', $nouns->formOf('угол', 'gen:sg'));
        self::assertSame('огня', $nouns->formOf('огонь', 'gen:sg'));
        self::assertSame('льда', $nouns->formOf('лёд', 'gen:sg'));
        self::assertSame('сна', $nouns->formOf('сон', 'gen:sg'));
        self::assertSame('узла', $nouns->formOf('узел', 'gen:sg'));

        // Одушевлённые: винительный = родительный, беглая выпадает и там.
        self::assertSame('орла', $nouns->formOf('орёл', 'acc:sg'));
        self::assertSame('львов', $nouns->formOf('лев', 'acc:pl'));

        // Женский род 3-го склонения: любовь → любви (беглая «о»).
        self::assertSame('любви', $nouns->formOf('любовь', 'gen:sg'));
        self::assertSame('любовью', $nouns->formOf('любовь', 'ins:sg'));

        // Во множественном беглая не «просачивается»: угол → углы, не «уголы».
        self::assertSame('углы', $nouns->formOf('угол', 'nom:pl'));
        self::assertSame('огни', $nouns->formOf('огонь', 'nom:pl'));
    }

    public function testRussianVerbTenses(): void
    {
        $verbs = Dictionary::load('ru', WordClass::Verb);
        $go = $verbs->find('идти');

        self::assertNotNull($go);
        // прошедшее время по родам — «пол» глагольной формы
        self::assertSame('шёл', $go->form('past:m'));
        self::assertSame('шла', $go->form('past:f'));
        self::assertSame('шло', $go->form('past:n'));
        // настоящее по лицам
        self::assertSame('идём', $go->form('pres:1pl'));
    }
}
