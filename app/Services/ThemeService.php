<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\Couleur;

/**
 * Couleurs du theme (principale, secondaire, tertiaire) choisies dans les parametres.
 * Elles pilotent l'interface (copie recoloree d'OneUI) et les documents PDF (PdfTheme).
 */
class ThemeService
{
    public const DEFAUTS = [
        'primaire' => '#5179d6',
        'secondaire' => '#3b4654',
        'tertiaire' => '#c5d2f1',
    ];

    /** A incrementer quand la facon de generer la copie change : cela renouvelle l'adresse (?v=) et le cache navigateur. */
    private const FORMAT = 2;

    /** Feuilles de style OneUI recolorables : cle d'URL => fichier. */
    public const FEUILLES = [
        'oneui' => 'oneui.css',
        'oneui-min' => 'oneui.min.css',
    ];

    /**
     * @return array{primaire: string, secondaire: string, tertiaire: string}
     */
    public function couleurs(): array
    {
        $couleurs = [];
        foreach (self::DEFAUTS as $role => $defaut) {
            $valeur = Setting::get('theme_' . $role);
            $couleurs[$role] = Couleur::valide($valeur) ? strtolower($valeur) : $defaut;
        }

        return $couleurs;
    }

    public function estParDefaut(): bool
    {
        return $this->couleurs() === self::DEFAUTS;
    }

    public function version(): string
    {
        return substr(md5(implode('|', $this->couleurs()) . '|f' . self::FORMAT), 0, 10);
    }

    /** Teinte tres claire de la principale (fonds des blocs d'information). */
    public function fond(): string
    {
        return Couleur::eclaircir($this->couleurs()['primaire'], 0.9);
    }

    /** Variables CSS exposees aux feuilles de style (custom.css) et a l'apercu. */
    public function variablesCss(): string
    {
        $c = $this->couleurs();

        return sprintf(
            ':root{--couleur-principale:%s;--couleur-secondaire:%s;--couleur-tertiaire:%s;--couleur-fond:%s;}',
            $c['primaire'], $c['secondaire'], $c['tertiaire'], $this->fond()
        );
    }

    /** URL de la feuille OneUI : l'originale tant que le theme est celui par defaut, sinon la copie recoloree. */
    public function urlFeuille(string $fichier): string
    {
        $cle = array_search($fichier, self::FEUILLES, true);

        if ($cle === false || $this->estParDefaut()) {
            return asset('assets/css/' . $fichier);
        }

        return route('theme.css', ['fichier' => $cle, 'v' => $this->version()]);
    }

    /** Contenu CSS recolore (genere une fois par jeu de couleurs puis garde sur disque). */
    public function css(string $cle): ?string
    {
        if (!isset(self::FEUILLES[$cle])) {
            return null;
        }

        $source = public_path('assets/css/' . self::FEUILLES[$cle]);
        if (!is_file($source)) {
            return null;
        }

        $cache = storage_path("app/theme/{$cle}-{$this->version()}.css");
        if (!is_file($cache)) {
            if (!is_dir(dirname($cache))) {
                mkdir(dirname($cache), 0755, true);
            }

            $c = $this->couleurs();
            // La copie est servie depuis /theme/ : les url() relatives (polices d'icones, images) de la
            // feuille d'origine doivent pointer vers le dossier assets/css/ d'origine
            $dossierCss = rtrim((string) parse_url(asset('assets/css/'), PHP_URL_PATH), '/');
            $css = self::recolorer(file_get_contents($source), $c['primaire'], $c['secondaire']);

            file_put_contents($cache, self::absolutiserUrls($css, $dossierCss));
        }

        return file_get_contents($cache);
    }

    public function purger(): void
    {
        foreach (glob(storage_path('app/theme/*.css')) ?: [] as $fichier) {
            @unlink($fichier);
        }
    }

    /**
     * Recolore une feuille OneUI : chaque nuance du bleu d'origine (#5179d6) et du gris sombre de la
     * barre laterale (#3b4654) est recalculee a partir de la nouvelle couleur, en gardant sa position
     * (plus claire ou plus sombre) par rapport a la couleur d'origine. Les couleurs semantiques
     * (succes, danger, avertissement, info) ne sont pas touchees.
     */
    public static function recolorer(string $css, string $primaire, string $secondaire): string
    {
        [, , $lPrimaire] = Couleur::hsl(self::DEFAUTS['primaire']);
        [, , $lSecondaire] = Couleur::hsl(self::DEFAUTS['secondaire']);

        $css = preg_replace_callback('/(#|%23)([0-9a-fA-F]{6})\b/', function ($m) use ($primaire, $secondaire, $lPrimaire, $lSecondaire) {
            $hex = '#' . strtolower($m[2]);
            [$h, $s, $l] = Couleur::hsl($hex);

            if ($h >= 218 && $h <= 228 && $s >= 0.40) {
                return $m[1] . ltrim(self::deplacer($primaire, $l, $lPrimaire), '#');
            }

            if ($h >= 212 && $h <= 222 && $s >= 0.15 && $s <= 0.25 && $l <= 0.35) {
                return $m[1] . ltrim(self::deplacer($secondaire, $l, $lSecondaire), '#');
            }

            return $m[0];
        }, $css);

        [$r, $g, $b] = Couleur::rgb($primaire);

        return preg_replace('/rgba\(\s*81\s*,\s*121\s*,\s*214\s*,/', "rgba({$r}, {$g}, {$b},", $css);
    }

    /**
     * Remplace les url() relatives (ex. ../fonts/icones.woff2) par des chemins absolus depuis la racine
     * du site, resolus par rapport a $dossierCss (ex. /assets/css). Les url() absolues et data: sont conservees.
     */
    public static function absolutiserUrls(string $css, string $dossierCss): string
    {
        return preg_replace_callback('/url\(\s*(["\']?)([^"\')]+)\1\s*\)/', function ($m) use ($dossierCss) {
            $url = $m[2];

            if (preg_match('#^(data:|https?:|//|/|\#)#i', $url)) {
                return $m[0];
            }

            $segments = explode('/', $dossierCss);
            foreach (explode('/', $url) as $partie) {
                if ($partie === '..') {
                    array_pop($segments);
                } elseif ($partie !== '.' && $partie !== '') {
                    $segments[] = $partie;
                }
            }

            return 'url(' . $m[1] . implode('/', $segments) . $m[1] . ')';
        }, $css);
    }

    /** Nuance de $base qui occupe, par rapport a elle, la meme place que $l par rapport a $lBase. */
    private static function deplacer(string $base, float $l, float $lBase): string
    {
        if ($l >= $lBase) {
            return Couleur::eclaircir($base, ($l - $lBase) / (1 - $lBase));
        }

        return Couleur::assombrir($base, ($lBase - $l) / $lBase);
    }
}
