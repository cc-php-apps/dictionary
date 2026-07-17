<?php

declare(strict_types=1);

/**
 * Немецкие существительные с нерегулярным словоизменением:
 * умлаут-плюрали и n-склонение.
 *
 * Формы: 4 падежа (nom/gen/dat/acc) × 2 числа. Род: m/f/n.
 */

return [
    'Mann' => ['g' => 'm', 'a' => true, 'f' => [
        'nom:sg' => 'Mann', 'gen:sg' => 'Mannes', 'dat:sg' => 'Mann', 'acc:sg' => 'Mann',
        'nom:pl' => 'Männer', 'gen:pl' => 'Männer', 'dat:pl' => 'Männern', 'acc:pl' => 'Männer',
    ]],
    'Frau' => ['g' => 'f', 'a' => true, 'f' => [
        'nom:sg' => 'Frau', 'gen:sg' => 'Frau', 'dat:sg' => 'Frau', 'acc:sg' => 'Frau',
        'nom:pl' => 'Frauen', 'gen:pl' => 'Frauen', 'dat:pl' => 'Frauen', 'acc:pl' => 'Frauen',
    ]],
    'Kind' => ['g' => 'n', 'a' => true, 'f' => [
        'nom:sg' => 'Kind', 'gen:sg' => 'Kindes', 'dat:sg' => 'Kind', 'acc:sg' => 'Kind',
        'nom:pl' => 'Kinder', 'gen:pl' => 'Kinder', 'dat:pl' => 'Kindern', 'acc:pl' => 'Kinder',
    ]],
    'Mensch' => ['g' => 'm', 'a' => true, 'f' => [
        'nom:sg' => 'Mensch', 'gen:sg' => 'Menschen', 'dat:sg' => 'Menschen', 'acc:sg' => 'Menschen',
        'nom:pl' => 'Menschen', 'gen:pl' => 'Menschen', 'dat:pl' => 'Menschen', 'acc:pl' => 'Menschen',
    ]],
    'Herr' => ['g' => 'm', 'a' => true, 'f' => [
        'nom:sg' => 'Herr', 'gen:sg' => 'Herrn', 'dat:sg' => 'Herrn', 'acc:sg' => 'Herrn',
        'nom:pl' => 'Herren', 'gen:pl' => 'Herren', 'dat:pl' => 'Herren', 'acc:pl' => 'Herren',
    ]],
    'Name' => ['g' => 'm', 'f' => [
        'nom:sg' => 'Name', 'gen:sg' => 'Namens', 'dat:sg' => 'Namen', 'acc:sg' => 'Namen',
        'nom:pl' => 'Namen', 'gen:pl' => 'Namen', 'dat:pl' => 'Namen', 'acc:pl' => 'Namen',
    ]],
    'Herz' => ['g' => 'n', 'f' => [
        'nom:sg' => 'Herz', 'gen:sg' => 'Herzens', 'dat:sg' => 'Herzen', 'acc:sg' => 'Herz',
        'nom:pl' => 'Herzen', 'gen:pl' => 'Herzen', 'dat:pl' => 'Herzen', 'acc:pl' => 'Herzen',
    ]],
    'Buch' => ['g' => 'n', 'f' => [
        'nom:sg' => 'Buch', 'gen:sg' => 'Buches', 'dat:sg' => 'Buch', 'acc:sg' => 'Buch',
        'nom:pl' => 'Bücher', 'gen:pl' => 'Bücher', 'dat:pl' => 'Büchern', 'acc:pl' => 'Bücher',
    ]],
    'Haus' => ['g' => 'n', 'f' => [
        'nom:sg' => 'Haus', 'gen:sg' => 'Hauses', 'dat:sg' => 'Haus', 'acc:sg' => 'Haus',
        'nom:pl' => 'Häuser', 'gen:pl' => 'Häuser', 'dat:pl' => 'Häusern', 'acc:pl' => 'Häuser',
    ]],
    'Stadt' => ['g' => 'f', 'f' => [
        'nom:sg' => 'Stadt', 'gen:sg' => 'Stadt', 'dat:sg' => 'Stadt', 'acc:sg' => 'Stadt',
        'nom:pl' => 'Städte', 'gen:pl' => 'Städte', 'dat:pl' => 'Städten', 'acc:pl' => 'Städte',
    ]],
    'Vater' => ['g' => 'm', 'a' => true, 'f' => [
        'nom:sg' => 'Vater', 'gen:sg' => 'Vaters', 'dat:sg' => 'Vater', 'acc:sg' => 'Vater',
        'nom:pl' => 'Väter', 'gen:pl' => 'Väter', 'dat:pl' => 'Vätern', 'acc:pl' => 'Väter',
    ]],
    'Mutter' => ['g' => 'f', 'a' => true, 'f' => [
        'nom:sg' => 'Mutter', 'gen:sg' => 'Mutter', 'dat:sg' => 'Mutter', 'acc:sg' => 'Mutter',
        'nom:pl' => 'Mütter', 'gen:pl' => 'Mütter', 'dat:pl' => 'Müttern', 'acc:pl' => 'Mütter',
    ]],
    'Tochter' => ['g' => 'f', 'a' => true, 'f' => [
        'nom:sg' => 'Tochter', 'gen:sg' => 'Tochter', 'dat:sg' => 'Tochter', 'acc:sg' => 'Tochter',
        'nom:pl' => 'Töchter', 'gen:pl' => 'Töchter', 'dat:pl' => 'Töchtern', 'acc:pl' => 'Töchter',
    ]],
    'Bruder' => ['g' => 'm', 'a' => true, 'f' => [
        'nom:sg' => 'Bruder', 'gen:sg' => 'Bruders', 'dat:sg' => 'Bruder', 'acc:sg' => 'Bruder',
        'nom:pl' => 'Brüder', 'gen:pl' => 'Brüder', 'dat:pl' => 'Brüdern', 'acc:pl' => 'Brüder',
    ]],
    'Apfel' => ['g' => 'm', 'f' => [
        'nom:sg' => 'Apfel', 'gen:sg' => 'Apfels', 'dat:sg' => 'Apfel', 'acc:sg' => 'Apfel',
        'nom:pl' => 'Äpfel', 'gen:pl' => 'Äpfel', 'dat:pl' => 'Äpfeln', 'acc:pl' => 'Äpfel',
    ]],
    'Garten' => ['g' => 'm', 'f' => [
        'nom:sg' => 'Garten', 'gen:sg' => 'Gartens', 'dat:sg' => 'Garten', 'acc:sg' => 'Garten',
        'nom:pl' => 'Gärten', 'gen:pl' => 'Gärten', 'dat:pl' => 'Gärten', 'acc:pl' => 'Gärten',
    ]],
    'Vogel' => ['g' => 'm', 'a' => true, 'f' => [
        'nom:sg' => 'Vogel', 'gen:sg' => 'Vogels', 'dat:sg' => 'Vogel', 'acc:sg' => 'Vogel',
        'nom:pl' => 'Vögel', 'gen:pl' => 'Vögel', 'dat:pl' => 'Vögeln', 'acc:pl' => 'Vögel',
    ]],
    'Wort' => ['g' => 'n', 'f' => [
        'nom:sg' => 'Wort', 'gen:sg' => 'Wortes', 'dat:sg' => 'Wort', 'acc:sg' => 'Wort',
        'nom:pl' => 'Wörter', 'gen:pl' => 'Wörter', 'dat:pl' => 'Wörtern', 'acc:pl' => 'Wörter',
    ]],
    'Auge' => ['g' => 'n', 'f' => [
        'nom:sg' => 'Auge', 'gen:sg' => 'Auges', 'dat:sg' => 'Auge', 'acc:sg' => 'Auge',
        'nom:pl' => 'Augen', 'gen:pl' => 'Augen', 'dat:pl' => 'Augen', 'acc:pl' => 'Augen',
    ]],
    'Junge' => ['g' => 'm', 'a' => true, 'f' => [
        'nom:sg' => 'Junge', 'gen:sg' => 'Jungen', 'dat:sg' => 'Jungen', 'acc:sg' => 'Jungen',
        'nom:pl' => 'Jungen', 'gen:pl' => 'Jungen', 'dat:pl' => 'Jungen', 'acc:pl' => 'Jungen',
    ]],
    'Hand' => ['g' => 'f', 'f' => [
        'nom:sg' => 'Hand', 'gen:sg' => 'Hand', 'dat:sg' => 'Hand', 'acc:sg' => 'Hand',
        'nom:pl' => 'Hände', 'gen:pl' => 'Hände', 'dat:pl' => 'Händen', 'acc:pl' => 'Hände',
    ]],
];
