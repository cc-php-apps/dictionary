<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary;

use CloudCastle\Dictionary\Exception\InvalidEntryException;

/**
 * Словарная запись: лемма, род/пол и точные словоформы.
 *
 * Формы адресуются строковыми ключами вида «падеж:число» («gen:sg»,
 * «nom:pl») или «время:вариант» («past:f», «pres:3sg») — схема ключей
 * задаётся классом слова и не навязывается пакетом. Запись иммутабельна.
 */
final class WordEntry
{
    /**
     * @param string $lemma начальная (словарная) форма
     * @param Gender $gender род слова либо пол носителя имени
     * @param array<string, string> $forms словоформы по строковым ключам
     * @param bool $animate одушевлённость (важна для винительного падежа)
     */
    public function __construct(
        public readonly string $lemma,
        public readonly Gender $gender,
        public readonly array $forms = [],
        public readonly bool $animate = false,
    ) {
        if ($lemma === '') {
            throw InvalidEntryException::emptyLemma();
        }
    }

    /**
     * Запись из компактного словарного массива.
     *
     * Ожидаемые ключи: `g` — код рода, `f` — карта форм, `a` — одушевлённость.
     *
     * @param string $lemma начальная форма
     * @param array{g?: string, f?: array<string, string>, a?: bool} $data компактные данные
     */
    public static function fromArray(string $lemma, array $data): self
    {
        return new self(
            $lemma,
            Gender::fromCode($data['g'] ?? Gender::Common->value),
            $data['f'] ?? [],
            $data['a'] ?? false,
        );
    }

    /**
     * Словоформа по ключу либо null, если форма не зафиксирована в словаре.
     *
     * @param string $key ключ формы («gen:sg», «past:f», …)
     *
     * @return ?string Словоформа по ключу либо null, если форма не зафиксирована в словаре
     */
    public function form(string $key): ?string
    {
        return $this->forms[$key] ?? null;
    }

    /**
     * Зафиксирована ли форма с данным ключом.
     *
     * @param string $key ключ словоформы
     *
     * @return bool true, если форма с таким ключом задана
     */
    public function hasForm(string $key): bool
    {
        return isset($this->forms[$key]);
    }

    /**
     * Все словоформы записи, включая лемму.
     *
     * @return list<string> уникальные формы в порядке словаря
     */
    public function allForms(): array
    {
        // spread сохраняет строковые ключи форм — array_unique работает
        // по значениям, финальный array_values выпрямляет список
        return array_values(array_unique([$this->lemma, ...$this->forms]));
    }

    /**
     * Компактное представление записи: обратная операция {@see fromArray()}.
     *
     * Разделы без содержимого опускаются: `f` — при отсутствии форм,
     * `a` — для неодушевлённых.
     *
     * @return array{g: string, f?: array<string, string>, a?: bool} компактные данные записи
     */
    public function toArray(): array
    {
        $data = ['g' => $this->gender->value];

        if ($this->forms !== []) {
            $data['f'] = $this->forms;
        }

        if ($this->animate) {
            $data['a'] = true;
        }

        return $data;
    }
}
