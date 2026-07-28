<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ListingImageCollectionService
{
    /**
     * @param array<int, UploadedFile> $files
     * @param array<int, string|null> $descriptions
     *
     * @return array<int, array<string, mixed>>
     */
    public function store(
        string $listingId,
        string $categoryFieldId,
        array $files,
        array $descriptions = [],
    ): array {
        $storedItems = [];
        $storedPaths = [];

        try {
            foreach ($files as $index => $file) {
                if (!$file instanceof UploadedFile) {
                    continue;
                }

                $path = $file->store(
                    "listings/{$listingId}/{$categoryFieldId}",
                    'public',
                );

                if ($path === false) {
                    throw new RuntimeException(
                        'A listing image could not be stored.',
                    );
                }

                $storedPaths[] = $path;

                $description = trim(
                    (string) (
                        $descriptions[$index]
                        ?? ''
                    ),
                );

                $storedItems[] = [
                    /*
                     * Store relative paths in the database.
                     */
                    'path' => $path,

                    'description' =>
                        $description !== ''
                        ? $description
                        : null,

                    'sort_order' => $index,

                    'original_name' =>
                        $file->getClientOriginalName(),

                    'mime_type' =>
                        $file->getMimeType(),

                    'size' =>
                        $file->getSize(),
                ];
            }

            return $storedItems;
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete(
                    $storedPaths,
                );
            }

            throw $exception;
        }
    }

    /**
     * Add public URLs when returning listing data.
     *
     * @param array<int, array<string, mixed>> $items
     *
     * @return array<int, array<string, mixed>>
     */
    public function withPublicUrls(
        array $items,
    ): array {
        return array_map(
            function (array $item): array {
                $path = $item['path']
                    ?? null;

                return [
                    ...$item,

                    'url' =>
                        is_string($path)
                        && $path !== ''
                        ? Storage::disk('public')->url($path)
                        : null,
                ];
            },
            $items,
        );
    }
}