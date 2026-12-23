<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;
use Endroid\QrCode\Builder\Builder;
use Intervention\Image\Laravel\Facades\Image;
use Endroid\QrCode\Writer\PngWriter;

/**
 * Images integrees aux PDF generes par dompdf (logo, signature, cachet, QR code).
 */
class PdfAssets
{
    /**
     * Image integree directement au PDF (independant du chroot de dompdf).
     */
    public static function dataUri(?string $path): ?string
    {
        if (!$path || !is_file($path)) {
            return null;
        }

        return 'data:' . (mime_content_type($path) ?: 'image/png') . ';base64,' . base64_encode(file_get_contents($path));
    }

    /**
     * Photo recadree au format portrait (3:4, photo d'identite) sans deformation :
     * l'image est centree et rognee, jamais etiree.
     */
    public static function photoIdentite(?string $path, int $largeur = 300, int $hauteur = 400): ?string
    {
        if (!$path || !is_file($path)) {
            return null;
        }

        return Image::read($path)->cover($largeur, $hauteur)->toJpeg(85)->toDataUri();
    }

    public static function logo(): ?string
    {
        return self::dataUri(Setting::getLogoPath());
    }

    public static function cachet(): ?string
    {
        return self::dataUri(Setting::getImagePath('school_cachet'));
    }

    /**
     * Signature personnelle de l'utilisateur ; a defaut, celle des parametres s'il est directeur general.
     */
    public static function signature(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        $path = $user->signaturePath()
            ?? ($user->hasRole('directeur_general') ? Setting::getImagePath('dg_signature') : null);

        return self::dataUri($path);
    }

    public static function qrCode(string $url, int $size = 240): string
    {
        $result = (new Builder(
            writer: new PngWriter(),
            data: $url,
            size: $size,
            margin: 0,
        ))->build();

        return $result->getDataUri();
    }
}
