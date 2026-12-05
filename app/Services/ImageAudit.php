<?php

namespace App\Services;

/** Rules for the "is this image too heavy?" check (plain PHP, so it can be tested alone). */
final class ImageAudit
{
    public const EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** Largest sensible file size (bytes) and pixel edge for each kind of image. */
    public const LIMITS = [
        'thumb' => ['bytes' => 120_000, 'edge' => 700],     // gallery thumbnails
        'photo' => ['bytes' => 600_000, 'edge' => 2000],    // full-size portfolio photos (after upload processing)
        'site'  => ['bytes' => 400_000, 'edge' => 2400],    // pictures that are part of the page design (hero, logo, ...)
    ];

    public static function kind(string $path): string
    {
        $p = str_replace('\\', '/', $path);
        if (str_contains($p, '/thumbs/')) {
            return 'thumb';
        }

        return str_contains($p, 'portfolio/') ? 'photo' : 'site';
    }

    /** @return string[] human sentences; empty array = fine */
    public static function problems(string $path, int $bytes, ?int $w, ?int $h): array
    {
        $kind = self::kind($path);
        $lim  = self::LIMITS[$kind];
        $out  = [];
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($bytes > $lim['bytes']) {
            $out[] = 'file is ' . self::size($bytes) . ' (aim for under ' . self::size($lim['bytes']) . ')';
        }
        if ($w && $h && max($w, $h) > $lim['edge']) {
            $out[] = "{$w}x{$h} px is bigger than needed (longest side {$lim['edge']} px is enough)";
        }
        if (in_array($ext, ['png'], true) && $bytes > 250_000 && $kind !== 'site') {
            $out[] = 'PNG photo: WebP/JPEG is much smaller';
        }

        return $out;
    }

    public static function size(int|float $bytes): string
    {
        return match (true) {
            $bytes >= 1_048_576 => round($bytes / 1_048_576, 1) . ' MB',
            $bytes >= 1024      => round($bytes / 1024) . ' KB',
            default             => (int) $bytes . ' B',
        };
    }

    /** Judges an API answer: size and time. */
    public static function apiProblems(int $bytes, float $ms): array
    {
        $out = [];
        if ($bytes > 300_000) {
            $out[] = 'answer is ' . self::size($bytes) . ' (over 300 KB: send fewer fields or add paging)';
        }
        if ($ms > 800) {
            $out[] = round($ms) . ' ms is slow (aim for under 800 ms; check the Atlas region and indexes)';
        }

        return $out;
    }
}
