<?php

namespace App\Console\Commands;

use App\Models\PortfolioItem;
use App\Services\ImageProcessor;
use ArrayObject;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Imports photos from a folder into the portfolio.
 *
 * Folder layout (one sub-folder per album, the folder name becomes the album name):
 *
 *   storage/app/portfolio-import/
 *       new-born/   photo1.jpg  photo2.jpg ...   -> album "New Born"
 *       events/     ...                          -> album "Events"
 *       maternity/  ...                          -> album "Maternity"
 *
 * Every photo goes through the same ImageProcessor as the upload API (resized, compressed, WebP,
 * thumbnail). Running the command again is safe: photos already imported (same file name) are skipped.
 */
class PortfolioImport extends Command
{
    protected $signature = 'portfolio:import
                            {folder? : Folder with one sub-folder per album (default: storage/app/portfolio-import)}
                            {--draft : Save new albums as drafts instead of publishing them}
                            {--dry-run : Only show what would be imported, change nothing}';

    protected $description = 'Create portfolio albums and import their photos from a folder';

    public function handle(ImageProcessor $processor): int
    {
        $root = rtrim((string) ($this->argument('folder') ?: storage_path('app/portfolio-import')), '/\\');

        if (! is_dir($root)) {
            $this->error("Folder not found: {$root}");
            $this->line('Create it and put one sub-folder per album inside, each with the photos (jpg, png or webp).');
            return self::FAILURE;
        }

        $albumDirs = array_filter(glob($root . DIRECTORY_SEPARATOR . '*') ?: [], 'is_dir');
        sort($albumDirs, SORT_NATURAL | SORT_FLAG_CASE);

        if (empty($albumDirs)) {
            $this->warn("No album folders found inside {$root}.");
            return self::FAILURE;
        }

        $dry    = (bool) $this->option('dry-run');
        $status = $this->option('draft') ? 'draft' : 'published';
        $disk   = Storage::disk('public');
        $totalAdded = 0;

        foreach ($albumDirs as $dir) {
            $title = Str::headline(basename($dir));      // "new-born" -> "New Born"
            $slug  = Str::slug($title);
            $files = $this->imageFilesIn($dir);

            $this->newLine();
            $this->info("Album: {$title}  ({$slug})  -  " . count($files) . ' photo(s) found');

            if (empty($files)) {
                continue;
            }

            if ($dry) {
                foreach ($files as $file) {
                    $this->line('  would import ' . basename($file));
                }
                continue;
            }

            $album = PortfolioItem::firstOrNew(['slug' => $slug]);

            if (! $album->exists) {
                $album->title       = $title;
                $album->category    = $title;
                $album->status      = $status;
                $album->is_featured = false;
                $album->save();
                $this->line('  created the album');
            }

            $photos = $this->listOf($album->photos);
            $images = $this->listOf($album->images);
            $known  = array_column($photos, 'original_name');
            $folder = 'portfolio/' . $album->getKey();
            $added  = 0;

            foreach ($files as $file) {
                $originalName = Str::limit(basename($file), 150, '');

                if (in_array($originalName, $known, true)) {
                    $this->line("  skipped {$originalName} (already imported)");
                    continue;
                }

                try {
                    $result = $processor->process($file);
                } catch (RuntimeException $e) {
                    $this->error("  FAILED {$originalName}: " . $e->getMessage());
                    continue;
                }

                $photoId = (string) Str::uuid();
                $name    = $photoId . '.' . $result['extension'];

                $disk->put("{$folder}/{$name}", $result['large']);
                $disk->put("{$folder}/thumbs/{$name}", $result['thumb']);

                $photos[] = [
                    'id'            => $photoId,
                    'url'           => "/storage/{$folder}/{$name}",
                    'thumb_url'     => "/storage/{$folder}/thumbs/{$name}",
                    'width'         => $result['width'],
                    'height'        => $result['height'],
                    'bytes'         => strlen($result['large']),
                    'original_name' => $originalName,
                    'uploaded_at'   => now()->toISOString(),
                ];
                $images[] = "/storage/{$folder}/{$name}";
                $added++;

                $this->line("  imported {$originalName}  ({$result['width']}x{$result['height']}, " . round(strlen($result['large']) / 1024) . ' KB)');
            }

            $album->photos = array_values($photos);
            $album->images = array_values($images);

            if (empty($album->cover_image) && ! empty($photos)) {
                $album->cover_image = $photos[0]['url'];
            }

            $album->save();
            $totalAdded += $added;
        }

        $this->newLine();
        $this->info($dry ? 'Dry run finished. Nothing was changed.' : "Done. {$totalAdded} photo(s) imported.");

        return self::SUCCESS;
    }

    /** jpg / jpeg / png / webp files in a folder, in natural name order (photo2 before photo10). */
    private function imageFilesIn(string $dir): array
    {
        $files = [];
        foreach (scandir($dir) ?: [] as $entry) {
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_file($path) && preg_match('/\.(jpe?g|png|webp)$/i', $entry)) {
                $files[] = $path;
            }
        }
        sort($files, SORT_NATURAL | SORT_FLAG_CASE);

        return $files;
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
