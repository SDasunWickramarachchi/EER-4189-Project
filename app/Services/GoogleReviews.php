<?php

namespace App\Services;

/**
 * Imports the reviews Google shows for the studio's Business Profile (Places API "New").
 *
 *   GET https://places.googleapis.com/v1/places/{PLACE_ID}   header X-Goog-Api-Key + X-Goog-FieldMask: reviews
 *
 * Google returns at most 5 reviews per place (the "most relevant" ones), so this is a
 * "top up" import, not a full history. Imported reviews are saved as PENDING: the admin
 * approves each one on the Reviews screen before it appears on the website.
 * Plain PHP (no Laravel) so it can be tested alone; the HTTP call is passed in.
 */
final class GoogleReviews
{
    public const URL = 'https://places.googleapis.com/v1/places/';

    /** @param callable(string $url, array $headers): array $get  returns [int status, array json] */
    public function __construct(private $get) {}

    /** @return array{reviews: array, rating: ?float, total: ?int} */
    public function fetch(string $placeId, string $apiKey): array
    {
        $placeId = trim($placeId);
        if ($apiKey === '' || $placeId === '') {
            throw new \RuntimeException('Add GOOGLE_PLACES_API_KEY and GOOGLE_PLACE_ID to .env first.');
        }
        if (! preg_match('/^[A-Za-z0-9_-]{10,200}$/', $placeId)) {
            throw new \RuntimeException('GOOGLE_PLACE_ID does not look like a Google place id (it starts with "ChIJ").');
        }

        [$status, $json] = ($this->get)(self::URL . rawurlencode($placeId), [
            'X-Goog-Api-Key'   => $apiKey,
            'X-Goog-FieldMask' => 'reviews,rating,userRatingCount',
        ]);

        if ($status === 403 || $status === 401) {
            throw new \RuntimeException('Google refused the key. Enable "Places API (New)" for the key and check billing/restrictions.');
        }
        if ($status === 404) {
            throw new \RuntimeException('Google does not know that place id.');
        }
        if ($status !== 200) {
            throw new \RuntimeException('Google answered with an error (' . $status . '). Try again later.');
        }

        return [
            'reviews' => self::map($json['reviews'] ?? []),
            'rating'  => isset($json['rating']) ? (float) $json['rating'] : null,
            'total'   => isset($json['userRatingCount']) ? (int) $json['userRatingCount'] : null,
        ];
    }

    /** Google review objects -> our testimonial fields. Reviews without text or rating are skipped. */
    public static function map(array $reviews): array
    {
        $out = [];
        foreach ($reviews as $r) {
            if (! is_array($r)) {
                continue;
            }
            $id      = (string) ($r['name'] ?? '');
            $rating  = (int) round((float) ($r['rating'] ?? 0));
            $text    = trim((string) ($r['originalText']['text'] ?? $r['text']['text'] ?? ''));
            $author  = trim((string) ($r['authorAttribution']['displayName'] ?? ''));

            if ($id === '' || $rating < 1 || $rating > 5 || $text === '') {
                continue;
            }

            $uri   = (string) ($r['authorAttribution']['uri'] ?? $r['googleMapsUri'] ?? '');
            $photo = (string) ($r['authorAttribution']['photoUri'] ?? '');

            $out[] = [
                'customer_name' => mb_substr($author !== '' ? $author : 'Google user', 0, 255),
                'rating'        => $rating,
                'message'       => mb_substr($text, 0, 2000),
                'status'        => 'pending',
                'source'        => 'google',
                'external_id'   => $id,
                'author_url'    => self::httpsOrNull($uri),
                'author_photo'  => self::httpsOrNull($photo),
                'published_at'  => isset($r['publishTime']) ? (string) $r['publishTime'] : null,
            ];
        }

        return $out;
    }

    private static function httpsOrNull(string $url): ?string
    {
        return preg_match('#^https://[^\s<>"\']+$#i', $url) ? $url : null;
    }
}
