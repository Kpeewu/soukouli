<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group'];

    /**
     * Cle de cache pour les parametres
     */
    protected const CACHE_KEY = 'app_settings';

    /**
     * Duree du cache en secondes (24 heures)
     */
    protected const CACHE_TTL = 86400;

    /**
     * Recuperer un parametre par sa cle
     */
    public static function get(string $key, $default = null)
    {
        $settings = self::getAllCached();

        return $settings[$key] ?? $default;
    }

    /**
     * Definir un parametre
     */
    public static function set(string $key, $value, string $type = 'string', string $group = 'general'): self
    {
        $setting = self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type, 'group' => $group]
        );

        // Invalider le cache
        self::clearCache();

        return $setting;
    }

    /**
     * Recuperer tous les parametres avec cache
     */
    public static function getAllCached(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return self::pluck('value', 'key')->toArray();
        });
    }

    /**
     * Recuperer les parametres par groupe
     */
    public static function getByGroup(string $group): array
    {
        return self::where('group', $group)->pluck('value', 'key')->toArray();
    }

    /**
     * Invalider le cache des parametres
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Recuperer l'URL du logo
     */
    public static function getLogoUrl(): string
    {
        $logo = self::get('school_logo', 'assets/images/logo2.png');

        // Si c'est un chemin relatif dans storage
        if (str_starts_with($logo, 'settings/')) {
            return asset('storage/' . $logo);
        }

        // Sinon c'est un chemin dans public/assets
        return asset($logo);
    }

    /**
     * Recuperer l'URL de l'image de fond de connexion
     */
    public static function getLoginBackgroundUrl(): string
    {
        $bg = self::get('login_background', 'assets/images/primaire.jpg');

        if (str_starts_with($bg, 'settings/')) {
            return asset('storage/' . $bg);
        }

        return asset($bg);
    }

    /**
     * Recuperer le chemin absolu du logo pour LaTeX
     */
    public static function getLogoPath(): string
    {
        $logo = self::get('school_logo', 'assets/images/logo2.png');

        if (str_starts_with($logo, 'settings/')) {
            return storage_path('app/public/' . $logo);
        }

        return public_path($logo);
    }

    /**
     * Chemin absolu d'une image stockee dans storage/app/public (signature, cachet...),
     * ou null si le parametre n'est pas defini ou que le fichier n'existe plus.
     */
    public static function getImagePath(string $key): ?string
    {
        $value = self::get($key);
        if (!$value) {
            return null;
        }

        $path = match (true) {
            // Signature et cachet : dossier prive, jamais expose publiquement
            str_starts_with($value, 'signatures/') => storage_path('app/' . $value),
            str_starts_with($value, 'settings/') => storage_path('app/public/' . $value),
            default => public_path($value),
        };

        return is_file($path) ? $path : null;
    }

    /**
     * URL publique d'une image de parametre, ou null si absente.
     */
    public static function getImageUrl(string $key): ?string
    {
        if (!self::getImagePath($key)) {
            return null;
        }

        $value = self::get($key);
        $url = match (true) {
            str_starts_with($value, 'signatures/') => route('settings.image-signature', $key),
            str_starts_with($value, 'settings/') => asset('storage/' . $value),
            default => asset($value),
        };

        // Le fichier garde le meme nom a chaque remplacement : on force le rafraichissement du cache navigateur
        return $url . '?v=' . filemtime(self::getImagePath($key));
    }

    /**
     * Informations de l'etablissement utilisees dans les en-tetes des documents PDF.
     */
    public static function schoolInfo(): array
    {
        return [
            'name' => self::get('school_name', 'Mon Avenir'),
            'full_name' => self::get('school_full_name', 'Complexe Prive Laique Mon Avenir'),
            'type' => self::get('school_type', 'COMPLEXE SCOLAIRE'),
            'motto' => self::get('school_motto', 'Travail - Discipline - Succes'),
            'bp' => self::get('school_bp', 'BP: 68'),
            'city' => self::get('school_city', 'SOKODE'),
            'country' => self::get('school_country', 'TOGO'),
            'phone' => self::get('school_phone', ''),
            'email' => self::get('school_email', ''),
            'address' => self::getFullAddress(),
        ];
    }

    /**
     * Recuperer le nom complet de l'ecole
     */
    public static function getSchoolFullName(): string
    {
        $type = self::get('school_type', 'COMPLEXE SCOLAIRE');
        $name = self::get('school_name', 'SOUKOULI');

        return $type . ' ' . $name;
    }

    /**
     * Recuperer l'adresse complete
     */
    public static function getFullAddress(): string
    {
        $bp = self::get('school_bp', 'BP: 68');
        $city = self::get('school_city', 'LOME');
        $country = self::get('school_country', 'TOGO');

        return $bp . ' ' . $city . ' - ' . $country;
    }
}
