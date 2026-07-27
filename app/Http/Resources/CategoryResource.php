<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryResource extends JsonResource
{
    public function toArray(
        Request $request,
    ): array {
        $imagePath = $this->normalisedImagePath();

        return [
            'id' => $this->id,

            'parent_id' => $this->parent_id,

            'name' => $this->name,

            'slug' => $this->slug,

            'description' => $this->description,

            /*
             * When an image exists, the icon should not
             * be exposed to the customer side.
             */
            'icon' => $imagePath === null
                ? $this->icon
                : null,

            /*
             * Relative image path stored in MySQL.
             *
             * Example:
             * categories/example.png
             */
            'image' => $imagePath,

            /*
             * Full image URL generated from the
             * public filesystem configuration.
             */
            'image_url' => $this->resolveImageUrl(
                $imagePath,
            ),

            'color' => $this->color
                ?? '#4F46E5',

            'is_active' => (bool) $this->is_active,

            'display_order' => (int) $this->display_order,

            /*
             * Parent information is returned only when
             * the parent relationship was loaded.
             */
            'parent' => $this->when(
                $this->relationLoaded('parent'),
                function (): ?array {
                    if ($this->parent === null) {
                        return null;
                    }

                    return [
                        'id' => $this->parent->id,
                        'name' => $this->parent->name,
                    ];
                },
            ),

            'parent_name' => $this->when(
                $this->relationLoaded('parent'),
                fn(): ?string => $this->parent?->name,
            ),

            /*
             * Admin counts are included only when they
             * were loaded by the controller.
             */
            'children_count' => $this->when(
                $this->hasLoadedAttribute(
                    'children_count',
                ),
                fn(): int => (int) $this->children_count,
            ),

            'fields_count' => $this->when(
                $this->hasLoadedAttribute(
                    'fields_count',
                ),
                fn(): int => (int) $this->fields_count,
            ),

            'listings_count' => $this->when(
                $this->hasLoadedAttribute(
                    'listings_count',
                ),
                fn(): int => (int) $this->listings_count,
            ),

            /*
             * The public endpoint loads activeChildren.
             *
             * Each child is transformed using this same
             * resource, producing a recursive tree.
             */
            'has_children' => $this->when(
                $this->relationLoaded(
                    'activeChildren',
                ),
                fn(): bool => $this->activeChildren
                    ->isNotEmpty(),
            ),

            'children' => $this->when(
                $this->relationLoaded(
                    'activeChildren',
                ),
                fn() => self::collection(
                    $this->activeChildren,
                ),
            ),

            'created_at' => $this->created_at
                    ?->toISOString(),

            'updated_at' => $this->updated_at
                    ?->toISOString(),
        ];
    }

    private function resolveImageUrl(
        ?string $imagePath,
    ): ?string {
        if ($imagePath === null) {
            return null;
        }

        /*
         * Keep externally hosted image URLs working.
         */
        if (
            Str::startsWith(
                $imagePath,
                [
                    'http://',
                    'https://',
                ],
            )
        ) {
            return $imagePath;
        }

        return Storage::disk(
            'public',
        )->url($imagePath);
    }

    private function normalisedImagePath(): ?string
    {
        if (
            !is_string($this->image)
            || trim($this->image) === ''
        ) {
            return null;
        }

        $image = trim(
            $this->image,
        );

        /*
         * Convert old Laravel storage URLs into
         * relative paths.
         *
         * Example:
         *
         * http://localhost:8000/storage/categories/image.png
         *
         * becomes:
         *
         * categories/image.png
         */
        if (
            Str::startsWith(
                $image,
                [
                    'http://',
                    'https://',
                ],
            )
        ) {
            $storageMarker = '/storage/';

            $position = strpos(
                $image,
                $storageMarker,
            );

            /*
             * This is an external image URL rather than
             * a Laravel public-storage URL.
             */
            if ($position === false) {
                return $image;
            }

            return ltrim(
                substr(
                    $image,
                    $position
                    + strlen($storageMarker),
                ),
                '/',
            );
        }

        $image = ltrim(
            $image,
            '/',
        );

        if (
            Str::startsWith(
                $image,
                'storage/',
            )
        ) {
            return Str::after(
                $image,
                'storage/',
            );
        }

        return $image;
    }

    private function hasLoadedAttribute(
        string $attribute,
    ): bool {
        return array_key_exists(
            $attribute,
            $this->resource->getAttributes(),
        );
    }
}