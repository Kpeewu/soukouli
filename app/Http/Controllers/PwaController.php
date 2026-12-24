<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class PwaController extends Controller
{
    private const SIZES = [192, 512];

    public function manifest(): JsonResponse
    {
        $nom = Setting::get('school_name', config('app.name'));
        $version = $this->logoVersion();

        $icons = [];
        foreach (self::SIZES as $size) {
            foreach (['any', 'maskable'] as $purpose) {
                $icons[] = [
                    'src' => route('pwa.icon', ['size' => $size, 'v' => $version]),
                    'sizes' => "{$size}x{$size}",
                    'type' => 'image/png',
                    'purpose' => $purpose,
                ];
            }
        }

        return response()->json([
            'name' => $nom,
            'short_name' => mb_substr($nom, 0, 12),
            'description' => 'Gestion scolaire ' . $nom,
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'lang' => 'fr',
            'theme_color' => '#ffffff',
            'background_color' => '#ffffff',
            'icons' => $icons,
        ], 200, ['Content-Type' => 'application/manifest+json'])
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function icon(int $size)
    {
        abort_unless(in_array($size, self::SIZES, true), 404);

        $logo = $this->logoPath();
        $dir = storage_path('app/pwa');
        File::ensureDirectoryExists($dir);
        $cache = "{$dir}/icon-{$size}-" . md5($logo . '|' . @filemtime($logo)) . '.png';

        if (!is_file($cache)) {
            if (!$this->generer($logo, $cache, $size)) {
                return response()->file(public_path('assets/media/favicons/favicon-192x192.png'), [
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }
            // Nettoie les anciennes versions de cette taille
            foreach (glob("{$dir}/icon-{$size}-*.png") as $old) {
                if ($old !== $cache) {
                    @unlink($old);
                }
            }
        }

        return response()->file($cache, ['Cache-Control' => 'public, max-age=86400']);
    }

    private function logoPath(): string
    {
        $path = Setting::getLogoPath();

        return is_file($path) ? $path : public_path('assets/images/logo.png');
    }

    private function logoVersion(): string
    {
        $logo = $this->logoPath();

        return substr(md5($logo . '|' . @filemtime($logo)), 0, 8);
    }

    /** Dessine le logo centré sur un carré blanc, avec une marge (zone sûre maskable). */
    private function generer(string $source, string $dest, int $size): bool
    {
        if (!function_exists('imagecreatefromstring') || !is_file($source)) {
            return false;
        }
        $data = @file_get_contents($source);
        $img = $data ? @imagecreatefromstring($data) : false;
        if (!$img) {
            return false;
        }

        $canvas = imagecreatetruecolor($size, $size);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagealphablending($canvas, true);

        $w = imagesx($img);
        $h = imagesy($img);
        $box = (int) round($size * 0.7);
        $ratio = min($box / $w, $box / $h);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));

        imagecopyresampled($canvas, $img, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);

        $ok = imagepng($canvas, $dest);
        imagedestroy($img);
        imagedestroy($canvas);

        return $ok;
    }
}
