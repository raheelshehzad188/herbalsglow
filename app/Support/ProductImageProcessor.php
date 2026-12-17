<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class ProductImageProcessor
{
    /**
     * Resize (max width), compress, and save as WebP (or JPEG if WebP unavailable).
     *
     * @return string|null Public path e.g. public/images/products/foo.webp
     */
    public static function store(
        UploadedFile $file,
        string $relativeDir,
        string $basename = '',
        int $maxWidth = 1600,
        int $quality = 82
    ): ?string {
        $relativeDir = trim(str_replace('\\', '/', $relativeDir), '/');
        $absDir = public_path($relativeDir);
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0775, true);
        }

        $real = $file->getRealPath();
        if (!$real || !is_readable($real)) {
            return null;
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        if ($ext === 'svg') {
            $name = ($basename !== '' ? $basename : (time() . '_' . uniqid())) . '.svg';
            $file->move($absDir, $name);

            return 'public/' . $relativeDir . '/' . $name;
        }

        $image = self::load($real, $ext);
        if ($image === false) {
            return null;
        }

        self::preserveAlpha($image);
        $w = imagesx($image);
        $h = imagesy($image);

        if ($maxWidth > 0 && $w > $maxWidth) {
            $nw = $maxWidth;
            $nh = (int) max(1, round($h * ($maxWidth / $w)));
            $resized = imagecreatetruecolor($nw, $nh);
            self::preserveAlpha($resized);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
            if (PHP_VERSION_ID < 80000) {
                imagedestroy($image);
            }
            $image = $resized;
        }

        $stem = $basename !== '' ? $basename : (time() . '_' . substr(uniqid(), -8));
        $name = $stem . '.webp';
        $full = $absDir . '/' . $name;

        $saved = false;
        if (function_exists('imagewebp')) {
            $saved = imagewebp($image, $full, max(1, min(100, $quality)));
        }
        if (!$saved) {
            $name = $stem . '.jpg';
            $full = $absDir . '/' . $name;
            $saved = imagejpeg($image, $full, max(60, min(95, $quality + 8)));
        }
        if (PHP_VERSION_ID < 80000) {
            imagedestroy($image);
        }

        if (!$saved || !is_file($full)) {
            return null;
        }

        return 'public/' . $relativeDir . '/' . $name;
    }

    /**
     * Re-encode an existing jpg, png, gif, or avif file as WebP beside it.
     *
     * @return string|null Absolute path of the new WebP file
     */
    public static function convertFile(string $absolutePath): ?string
    {
        if (!is_file($absolutePath)) {
            return null;
        }
        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'avif'], true)) {
            return null;
        }
        $image = self::load($absolutePath, $ext);
        if ($image === false) {
            return null;
        }
        self::preserveAlpha($image);
        $dest = preg_replace('/\.[^.]+$/', '.webp', $absolutePath);
        $saved = function_exists('imagewebp') ? imagewebp($image, $dest, 82) : false;
        if (PHP_VERSION_ID < 80000) {
            imagedestroy($image);
        }
        if (!$saved || !is_file($dest) || filesize($dest) < 20) {
            if (is_file($dest)) {
                @unlink($dest);
            }
            return null;
        }

        return $dest;
    }

    /**
     * @return resource|\GdImage|false
     */
    protected static function load(string $path, string $ext = '')
    {
        $ext = strtolower($ext);
        if ($ext === 'avif' && function_exists('imagecreatefromavif')) {
            $image = @imagecreatefromavif($path);
            if ($image !== false) {
                return $image;
            }
        }
        $contents = @file_get_contents($path);
        if ($contents !== false && $contents !== '') {
            $image = @imagecreatefromstring($contents);
            if ($image !== false) {
                return $image;
            }
        }
        if ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $image = @imagecreatefromwebp($path);
            if ($image !== false) {
                return $image;
            }
        }

        return false;
    }

    protected static function preserveAlpha($image): void
    {
        if (!is_resource($image) && !($image instanceof \GdImage)) {
            return;
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }
}