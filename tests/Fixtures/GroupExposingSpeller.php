<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Tests\Fixtures;

use CloudCastle\Dictionary\Gender;
use CloudCastle\Dictionary\Speller\AbstractSpeller;

/**
 * Тестовый спеллер, открывающий защищённую механику группировки цифр.
 */
final class GroupExposingSpeller extends AbstractSpeller
{
    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function spell(int $number, Gender $gender = Gender::Masculine): string
    {
        return '';
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    protected function decimalWords(int $integer, string $fraction): string
    {
        return '';
    }

    /**
     * Открывает {@see AbstractSpeller::groups()} для прямых проверок.
     *
     * @param int $number исходное целое
     *
     * @return list<int> тройки цифр, старшие первыми
     */
    public function exposedGroups(int $number): array
    {
        return $this->groups($number);
    }

    /**
     * Открывает {@see AbstractSpeller::groupsBy()} для прямых проверок.
     *
     * @param int $number исходное целое
     * @param positive-int $divisor делитель разряда
     *
     * @return list<int> группы цифр, старшие первыми
     */
    public function exposedGroupsBy(int $number, int $divisor): array
    {
        return $this->groupsBy($number, $divisor);
    }
}
