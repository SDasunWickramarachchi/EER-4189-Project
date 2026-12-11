<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Services\ImageProcessor;
use ArrayObject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Admin photo management for one portfolio item (album).
 *
 * Each portfolio item keeps:
 *   photos       list of {id, url, thumb_url, width, height, bytes, original_name, uploaded_at}
 *   images       list of the full-size urls (kept in sync, so older code that reads "images" still works)
 *   cover_image  url of the cover photo
 */
class PortfolioImageController extends Controller
{
    private const DISK = 'public';

    // POST /api/admin/portfolios/{id}/images   (form-data, field name: images[])
    public function store(Request $request, string $id, ImageProcessor $processor)
    {
        $portfolio = PortfolioItem::findOrFail($id);

        $request->validate([
            'images'   => 'required|array|min:1|max:10',
            'images.*' => 'required|file|mimes:jpg,jpeg,png,webp|max:20480',
        ], [
            'images.required'   => 'No photos were received. If you selected photos, their total size may be above the server limit (post_max_size in php.ini).',
            'images.max'        => 'You can upload at most 10 photos at a time.',
            'images.*.uploaded' => 'A photo could not be uploaded. It may be larger than the server limit (upload_max_filesize in php.ini).',
            'images.*.mimes'    => 'Only JPG, PNG or WebP photos are allowed.',
            'images.*.max'      => 'Each photo must be 20 MB or smaller.',
        ]);

        $disk = Storage::disk(self::DISK);
        $dir  = 'portfolio/' . $portfolio->getKey();

        $added  = [];
        $failed = [];

        foreach ($request->file('images') as $file) {
            $originalName = Str::limit($file->getClientOriginalName(), 150, '');

            try {
                $result = $processor->process($file->getRealPath());
            } catch (RuntimeException $e) {
                $failed[] = ['name' => $originalName, 'reason' => $e->getMessage()];
                continue;
            }

            $photoId = (string) Str::uuid();
            $name    = $photoId . '.' . $result['extension'];

            $disk->put("{$dir}/{$name}", $result['large']);
            $disk->put("{$dir}/thumbs/{$name}", $result['thumb']);

            $added[] = [
                'id'            => $photoId,
                'url'           => "/storage/{$dir}/{$name}",
                'thumb_url'     => "/storage/{$dir}/thumbs/{$name}",
                'width'         => $result['width'],
                'height'        => $result['height'],
                'bytes'         => strlen($result['large']),
                'original_name' => $originalName,
                'uploaded_at'   => now()->toISOString(),
            ];
        }

        if (empty($added)) {
            return response()->json([
                'message' => 'None of the photos could be saved.',
                'failed'  => $failed,
            ], 422);
        }

        $photos = $this->listOf($portfolio->photos);
        $images = $this->listOf($portfolio->images);

        foreach ($added as $photo) {
            $photos[] = $photo;
            $images[] = $photo['url'];
        }

        $portfolio->photos = array_values($photos);
        $portfolio->images = array_values($images);

        if (empty($portfolio->cover_image)) {
            $portfolio->cover_image = $added[0]['url'];
        }

        $portfolio->save();

        return response()->json([
            'message'  => count($added) . ' photo(s) uploaded.',
            'uploaded' => $added,
            'failed'   => $failed,
            'data'     => $portfolio,
        ], 201);
    }

    // DELETE /api/admin/portfolios/{id}/images/{imageId}
    public function destroy(string $id, string $imageId)
    {
        $portfolio = PortfolioItem::findOrFail($id);

        $photos = $this->listOf($portfolio->photos);
        $target = null;
        foreach ($photos as $photo) {
            if (($photo['id'] ?? null) === $imageId) {
                $target = $photo;
                break;
            }
        }

        if ($target === null) {
            return response()->json(['message' => 'Photo not found in this portfolio item.'], 404);
        }

        // Delete the files, but only inside this item's own folder
        $disk   = Storage::disk(self::DISK);
        $prefix = 'portfolio/' . $portfolio->getKey() . '/';
        foreach (['url', 'thumb_url'] as $key) {
            $path = Str::after((string) ($target[$key] ?? ''), '/storage/');
            if ($path !== '' && str_starts_with($path, $prefix) && ! str_contains($path, '..')) {
                $disk->delete($path);
            }
        }

        $portfolio->photos = array_values(array_filter($photos, fn ($p) => ($p['id'] ?? null) !== $imageId));
        $portfolio->images = array_values(array_filter(
            $this->listOf($portfolio->images),
            fn ($url) => $url !== ($target['url'] ?? null)
        ));

        if ($portfolio->cover_image === ($target['url'] ?? null)) {
            $portfolio->cover_image = $portfolio->photos[0]['url'] ?? null;
        }

        $portfolio->save();

        return response()->json([
            'message' => 'Photo removed.',
            'data'    => $portfolio,
        ]);
    }

    // PUT /api/admin/portfolios/{id}/cover   body: { "image_id": "..." }
    public function setCover(Request $request, string $id)
    {
        $portfolio = PortfolioItem::findOrFail($id);

        $validated = $request->validate([
            'image_id' => 'required|string',
        ]);

        foreach ($this->listOf($portfolio->photos) as $photo) {
            if (($photo['id'] ?? null) === $validated['image_id']) {
                $portfolio->cover_image = $photo['url'];
                $portfolio->save();

                return response()->json([
                    'message' => 'Cover photo updated.',
                    'data'    => $portfolio,
                ]);
            }
        }

        return response()->json(['message' => 'Photo not found in this portfolio item.'], 404);
    }

    /** MongoDB may hand back a BSONArray object instead of a plain array. Always give a plain array. */
    private function listOf(mixed $value): array
    {
        if ($value instanceof ArrayObject) {
            return $value->getArrayCopy();
        }

        return is_array($value) ? $value : [];
    }
}
