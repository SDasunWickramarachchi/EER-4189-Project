<?php

namespace App\Services;

use App\Models\Testimonial;
use Illuminate\Support\Facades\Http;

/** Glue between Google, config and MongoDB (used by the admin button and the artisan command). */
final class GoogleImporter
{
    /** @return array{found:int, added:int, skipped:int, rating:?float, total:?int} */
    public static function run(): array
    {
        $svc = new GoogleReviews(function (string $url, array $headers) {
            $res = Http::timeout(15)->withHeaders($headers)->acceptJson()->get($url);

            return [$res->status(), $res->json() ?? []];
        });

        $data = $svc->fetch((string) config('ashan.google.place_id'), (string) config('ashan.google.api_key'));

        $added = 0;
        foreach ($data['reviews'] as $row) {
            // Same Google review imported twice = skipped (so re-running is safe, and a review
            // the admin rejected or edited is never brought back).
            if (Testimonial::where('external_id', $row['external_id'])->exists()) {
                continue;
            }
            Testimonial::create($row);
            $added++;
        }

        return ['found' => count($data['reviews']), 'added' => $added,
            'skipped' => count($data['reviews']) - $added, 'rating' => $data['rating'], 'total' => $data['total']];
    }
}
