<?php

namespace App\Support;

use App\Services\ThemeService;

/**
 * Couleurs des documents PDF : elles suivent le theme choisi dans les parametres
 * (couleurs principale, secondaire et tertiaire), par defaut celles d'OneUI.
 */
final class PdfTheme
{
    public const BORDURE = '#e4e7ed';
    public const TEXTE = '#222222';
    public const TEXTE_DISCRET = '#6b7280';

    /** Titres, en-tetes de tableaux, cartouches. */
    public static function primaire(): string
    {
        return self::couleurs()['primaire'];
    }

    /** Textes de titres et mentions sombres. */
    public static function secondaire(): string
    {
        return self::couleurs()['secondaire'];
    }

    /** Variante tres sombre de la secondaire (noms, valeurs). */
    public static function secondaireFonce(): string
    {
        return Couleur::assombrir(self::secondaire(), 0.34);
    }

    /** Accent : filets, bordures claires des cartes et blocs d'information. */
    public static function tertiaire(): string
    {
        return self::couleurs()['tertiaire'];
    }

    /** Fond des blocs d'information. */
    public static function fond(): string
    {
        return Couleur::eclaircir(self::primaire(), 0.9);
    }

    public static function bordureTableau(): string
    {
        return Couleur::melanger(self::primaire(), '#f1f1f1', 0.75);
    }

    private static function couleurs(): array
    {
        return app(ThemeService::class)->couleurs();
    }
}
