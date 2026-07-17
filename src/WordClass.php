<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary;

/**
 * Класс слова — раздел словаря.
 *
 * Каждый класс хранится отдельным словарём: у существительных формы
 * по падежам и числам, у глаголов — по временам и лицам, у имён
 * ключевая информация — пол.
 */
enum WordClass: string
{
    /** Существительные: формы «падеж:число» (nom:sg … prep:pl). */
    case Noun = 'noun';

    /** Глаголы: формы «время:вариант» (past:m, pres:1sg, fut:3pl…). */
    case Verb = 'verb';

    /** Личные имена: пол и падежные формы. */
    case GivenName = 'name';

    /** Фамилии: пол-зависимые падежные формы. */
    case Surname = 'surname';
}
