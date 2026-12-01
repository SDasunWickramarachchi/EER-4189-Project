<?php

namespace App\Services;

use GdImage;
use RuntimeException;

/**
 * Checks, resizes and compresses an uploaded photo (uses PHP's GD extension).
 *
 *  - accepts only real JPG, PNG or WebP images (checks the file content, not its name)
 *  - rejects huge images (more than 50 megapixels) that would exhaust server memory
 *  - fixes phone/camera rotation, then removes all EXIF data (including GPS location)
 *  - makes a "large" copy (longest side max 2000 px) and a "thumb" copy (max 600 px)
 *  - never enlarges a small photo
 *  - saves as WebP (smaller files). Falls back to JPEG if this PHP has no WebP support.
 *
 * This class does not touch the disk or Laravel, it only returns the image bytes.
 */
class ImageProcessor
{
    public const LARGE_EDGE = 2000;
    public const THUMB_EDGE = 600;
    public const MAX_PIXELS = 50_000_000;
    public const WEBP_QUALITY = 82;
    public const JPEG_QUALITY = 85;

    private const ALLOWED = [
        IMAGETYPE_JPEG => 'jpeg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    /**
     * @return array{large:string, thumb:string, extension:string, width:int, height:int}
     * @throws RuntimeException with a plain-English reason
     */
    public function process(string $sourcePath): array
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('The PHP GD extension is not enabled. In php.ini remove the ";" before extension=gd, then restart the server.');
        }

        $info = @getimagesize($sourcePath);
        if ($info === false || ! isset(self::ALLOWED[$info[2]])) {
            throw new RuntimeException('Only JPG, PNG or WebP photos are allowed, and this file is not a valid one.');
        }

        [$width, $height, $type] = $info;

        if ($width * $height > self::MAX_PIXELS) {
            throw new RuntimeException('This photo is too large (' . round($width * $height / 1_000_000) . ' megapixels). The maximum is 50 megapixels.');
        }

        $this->ensureMemory($width, $height);

        // GD can "succeed" on a cut-off JPEG and give a half-grey picture. Catch its warnings
        // so a damaged file is rejected instead of being saved.
        $warning = null;
        set_error_handler(function (int $no, string $message) use (&$warning) {
            $warning = $message;
            return true;
        });

        try {
            $image = match ($type) {
                IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
                IMAGETYPE_PNG  => imagecreatefrompng($sourcePath),
                IMAGETYPE_WEBP => imagecreatefromwebp($sourcePath),
            };
        } finally {
            restore_error_handler();
        }

        if ($image === false || ($warning !== null && preg_match('/premature|corrupt|truncat|unrecoverable/i', $warning))) {
            throw new RuntimeException('This image file is damaged or incomplete (or an unsupported variant, such as an animated WebP). Please export it again and retry.');
        }

        // WebP cannot be written from palette (8-bit) images
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        if ($type === IMAGETYPE_JPEG) {
            $image = $this->applyOrientation($image, $sourcePath);
        }

        $large = $this->fit($image, self::LARGE_EDGE);
        $thumb = $this->fit($large, self::THUMB_EDGE);

        [$largeBytes, $extension] = $this->encode($large);
        [$thumbBytes]             = $this->encode($thumb);

        return [
            'large'     => $largeBytes,
            'thumb'     => $thumbBytes,
            'extension' => $extension,
            'width'     => imagesx($large),
            'height'    => imagesy($large),
        ];
    }

    /** Shrink so the longest side is at most $maxEdge. Never enlarges. */
    private function fit(GdImage $src, int $maxEdge): GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        if (max($w, $h) <= $maxEdge) {
            return $src;
        }

        $scale = $maxEdge / max($w, $h);
        $newW  = max(1, (int) round($w * $scale));
        $newH  = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

        return $dst;
    }

    /** Turn the image into file bytes. Returns [bytes, extension]. */
    private function encode(GdImage $image): array
    {
        if (function_exists('imagewebp')) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            ob_start();
            $ok = imagewebp($image, null, self::WEBP_QUALITY);
            $data = (string) ob_get_clean();
            if ($ok && $data !== '') {
                return [$data, 'webp'];
            }
        }

        // JPEG fallback: has no transparency, so put the image on a white background
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagealphablending($canvas, true);
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imageinterlace($canvas, true);

        ob_start();
        imagejpeg($canvas, null, self::JPEG_QUALITY);

        return [(string) ob_get_clean(), 'jpg'];
    }

    /** Cameras and phones store rotation in EXIF. GD ignores it, so apply it here. */
    private function applyOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif  = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3       => 180,
            6       => -90,   // GD rotates counter-clockwise, so -90 = turn right
            8       => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated !== false ? $rotated : $image;
    }

    /** Decoding a big photo needs roughly 9 bytes per pixel. Raise PHP's limit if needed. */
    private function ensureMemory(int $width, int $height): void
    {
        $limit = ini_get('memory_limit');
        if ($limit === '-1' || $limit === false) {
            return;
        }

        $needed = (int) ($width * $height * 9) + 64 * 1024 * 1024;

        if ($this->toBytes($limit) >= $needed) {
            return;
        }

        @ini_set('memory_limit', (string) $needed);

        if ($this->toBytes((string) ini_get('memory_limit')) < $needed) {
            throw new RuntimeException('This photo is too large for the server memory limit. Ask the administrator to raise memory_limit in php.ini (for example to 512M).');
        }
    }

    private function toBytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtoupper(substr($value, -1))) {
            'G'     => $number * 1024 ** 3,
            'M'     => $number * 1024 ** 2,
            'K'     => $number * 1024,
            default => $number,
        };
    }
}
