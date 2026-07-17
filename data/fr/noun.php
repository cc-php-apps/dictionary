<?php

declare(strict_types=1);

/**
 * Французские существительные с нерегулярным множественным числом.
 *
 * Формы: «nom:sg» и «nom:pl» (падежей нет). Род: m/f.
 */

return [
    'journal' => ['g' => 'm', 'f' => ['nom:sg' => 'journal', 'nom:pl' => 'journaux']],
    'travail' => ['g' => 'm', 'f' => ['nom:sg' => 'travail', 'nom:pl' => 'travaux']],
    'cheval' => ['g' => 'm', 'a' => true, 'f' => ['nom:sg' => 'cheval', 'nom:pl' => 'chevaux']],
    'animal' => ['g' => 'm', 'a' => true, 'f' => ['nom:sg' => 'animal', 'nom:pl' => 'animaux']],
    'œil' => ['g' => 'm', 'f' => ['nom:sg' => 'œil', 'nom:pl' => 'yeux']],
    'ciel' => ['g' => 'm', 'f' => ['nom:sg' => 'ciel', 'nom:pl' => 'cieux']],
    'eau' => ['g' => 'f', 'f' => ['nom:sg' => 'eau', 'nom:pl' => 'eaux']],
    'gâteau' => ['g' => 'm', 'f' => ['nom:sg' => 'gâteau', 'nom:pl' => 'gâteaux']],
    'château' => ['g' => 'm', 'f' => ['nom:sg' => 'château', 'nom:pl' => 'châteaux']],
    'feu' => ['g' => 'm', 'f' => ['nom:sg' => 'feu', 'nom:pl' => 'feux']],
    'jeu' => ['g' => 'm', 'f' => ['nom:sg' => 'jeu', 'nom:pl' => 'jeux']],
    'bijou' => ['g' => 'm', 'f' => ['nom:sg' => 'bijou', 'nom:pl' => 'bijoux']],
    'caillou' => ['g' => 'm', 'f' => ['nom:sg' => 'caillou', 'nom:pl' => 'cailloux']],
    'chou' => ['g' => 'm', 'f' => ['nom:sg' => 'chou', 'nom:pl' => 'choux']],
    'genou' => ['g' => 'm', 'f' => ['nom:sg' => 'genou', 'nom:pl' => 'genoux']],
    'hibou' => ['g' => 'm', 'a' => true, 'f' => ['nom:sg' => 'hibou', 'nom:pl' => 'hiboux']],
    'pou' => ['g' => 'm', 'a' => true, 'f' => ['nom:sg' => 'pou', 'nom:pl' => 'poux']],
    'monsieur' => ['g' => 'm', 'a' => true, 'f' => ['nom:sg' => 'monsieur', 'nom:pl' => 'messieurs']],
    'madame' => ['g' => 'f', 'a' => true, 'f' => ['nom:sg' => 'madame', 'nom:pl' => 'mesdames']],
    'mademoiselle' => ['g' => 'f', 'a' => true, 'f' => ['nom:sg' => 'mademoiselle', 'nom:pl' => 'mesdemoiselles']],
];
