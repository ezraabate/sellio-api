<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CategoryController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Public customer category tree
    |--------------------------------------------------------------------------
    |
    | GET /api/categories
    |
    | Returns only active root categories.
    | Each root category contains its active children
    | and descendants under the children property.
    |
    */

    public function publicIndex(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->with('activeChildren')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        return CategoryResource::collection(
            $categories,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Admin category list
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request,
    ): AnonymousResourceCollection {
        $perPage = min(
            max(
                $request->integer(
                    'per_page',
                    10,
                ),
                1,
            ),
            500,
        );

        $query = Category::query()
            ->with([
                'parent:id,name',
            ])
            ->withCount([
                'children',
                'fields',
            ]);

        $query->search(
            $request
                ->string('search')
                ->toString(),
        );

        $status = $request
            ->string('status')
            ->toString();

        if ($status === 'active') {
            $query->where(
                'is_active',
                true,
            );
        }

        if ($status === 'inactive') {
            $query->where(
                'is_active',
                false,
            );
        }

        if (
            $request->filled(
                'parent_id',
            )
        ) {
            $parentId = $request
                ->string('parent_id')
                ->toString();

            if ($parentId === 'root') {
                $query->whereNull(
                    'parent_id',
                );
            } else {
                $query->where(
                    'parent_id',
                    $parentId,
                );
            }
        }

        $categories = $query
            ->orderByRaw(
                'CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END',
            )
            ->orderBy('parent_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return CategoryResource::collection(
            $categories,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Create category
    |--------------------------------------------------------------------------
    */

    public function store(
        StoreCategoryRequest $request,
    ): JsonResponse {
        $newImagePath = null;

        try {
            $newImagePath = $this->storeUploadedImage(
                $request,
            );

            $validated = $request->validated();

            unset(
                $validated['image'],
                $validated['remove_image'],
            );

            $validated['image'] = $newImagePath;

            /*
             * Categories with an image do not use an icon.
             */
            if ($newImagePath !== null) {
                $validated['icon'] = null;
            }

            $category = DB::transaction(
                fn(): Category => Category::query()->create(
                    $validated,
                ),
            );

            return $this
                ->makeResource($category)
                ->response()
                ->setStatusCode(
                    Response::HTTP_CREATED,
                );
        } catch (Throwable $exception) {
            $this->deleteStoredImage(
                $newImagePath,
            );

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Show category
    |--------------------------------------------------------------------------
    */

    public function show(
        Category $category,
    ): CategoryResource {
        return $this->makeResource(
            $category,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update category
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdateCategoryRequest $request,
        Category $category,
    ): CategoryResource {
        $oldImagePath = $this->normaliseStoredImagePath(
            $category->image,
        );

        $newImagePath = null;

        try {
            $newImagePath = $this->storeUploadedImage(
                $request,
            );

            $validated = $request->validated();

            $removeImage = (bool) (
                $validated['remove_image']
                ?? false
            );

            unset(
                $validated['image'],
                $validated['remove_image'],
            );

            if ($newImagePath !== null) {
                $validated['image'] = $newImagePath;
                $validated['icon'] = null;
            } elseif ($removeImage) {
                $validated['image'] = null;
            } else {
                /*
                 * Keep the current image while normalising
                 * old full storage URLs.
                 */
                $validated['image'] = $oldImagePath;

                if ($oldImagePath !== null) {
                    $validated['icon'] = null;
                }
            }

            DB::transaction(
                function () use ($category, $validated, ): void {
                    $category->update(
                        $validated,
                    );
                },
            );

            if (
                $oldImagePath !== null
                && (
                    $newImagePath !== null
                    || $removeImage
                )
                && $oldImagePath !== $newImagePath
            ) {
                $this->deleteStoredImage(
                    $oldImagePath,
                );
            }

            return $this->makeResource(
                $category->refresh(),
            );
        } catch (Throwable $exception) {
            $this->deleteStoredImage(
                $newImagePath,
            );

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Update category status
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        Request $request,
        Category $category,
    ): CategoryResource {
        $validated = $request->validate([
            'is_active' => [
                'required',
                'boolean',
            ],
        ]);

        $category->update([
            'is_active' => $validated['is_active'],
        ]);

        return $this->makeResource(
            $category->refresh(),
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Delete category
    |--------------------------------------------------------------------------
    */

    public function destroy(
        Category $category,
    ): Response|JsonResponse {
        if (
            $category
                ->children()
                ->exists()
        ) {
            return response()->json([
                'message' =>
                    'This category has child categories. Move or delete the child categories first.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (
            $category
                ->fields()
                ->exists()
        ) {
            return response()->json([
                'message' =>
                    'This category has category fields. Delete or move the fields first.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (
            Schema::hasTable(
                'listings',
            )
        ) {
            $listingsQuery = DB::table(
                'listings',
            )->where(
                    'category_id',
                    $category->id,
                );

            if (
                Schema::hasColumn(
                    'listings',
                    'deleted_at',
                )
            ) {
                $listingsQuery->whereNull(
                    'deleted_at',
                );
            }

            if ($listingsQuery->exists()) {
                return response()->json([
                    'message' =>
                        'This category has listings and cannot be deleted.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $category->delete();

        return response()->noContent();
    }

    /*
    |--------------------------------------------------------------------------
    | Resource helper
    |--------------------------------------------------------------------------
    */

    private function makeResource(
        Category $category,
    ): CategoryResource {
        $category->load([
            'parent:id,name',
        ]);

        $category->loadCount([
            'children',
            'fields',
        ]);

        return new CategoryResource(
            $category,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Store uploaded image
    |--------------------------------------------------------------------------
    */

    private function storeUploadedImage(
        Request $request,
    ): ?string {
        if (
            !$request->hasFile(
                'image',
            )
        ) {
            return null;
        }

        $uploadedFile = $request->file(
            'image',
        );

        if (
            !$uploadedFile instanceof UploadedFile
        ) {
            return null;
        }

        $storedPath = $uploadedFile->store(
            'categories',
            'public',
        );

        if ($storedPath === false) {
            throw new RuntimeException(
                'The category image could not be stored.',
            );
        }

        return $storedPath;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalise stored image path
    |--------------------------------------------------------------------------
    */

    private function normaliseStoredImagePath(
        mixed $imagePath,
    ): ?string {
        if (
            !is_string($imagePath)
            || trim($imagePath) === ''
        ) {
            return null;
        }

        $imagePath = trim(
            $imagePath,
        );

        if (
            Str::startsWith(
                $imagePath,
                [
                    'http://',
                    'https://',
                ],
            )
        ) {
            $storageMarker = '/storage/';

            $position = strpos(
                $imagePath,
                $storageMarker,
            );

            /*
             * Keep external image URLs unchanged.
             */
            if ($position === false) {
                return $imagePath;
            }

            return ltrim(
                substr(
                    $imagePath,
                    $position
                    + strlen($storageMarker),
                ),
                '/',
            );
        }

        $imagePath = ltrim(
            $imagePath,
            '/',
        );

        if (
            Str::startsWith(
                $imagePath,
                'storage/',
            )
        ) {
            return Str::after(
                $imagePath,
                'storage/',
            );
        }

        return $imagePath;
    }

    /*
    |--------------------------------------------------------------------------
    | Delete stored image
    |--------------------------------------------------------------------------
    */

    private function deleteStoredImage(
        ?string $imagePath,
    ): void {
        $imagePath = $this->normaliseStoredImagePath(
            $imagePath,
        );

        if (
            $imagePath === null
            || $imagePath === ''
        ) {
            return;
        }

        if (
            Str::startsWith(
                $imagePath,
                [
                    'http://',
                    'https://',
                ],
            )
        ) {
            return;
        }

        Storage::disk(
            'public',
        )->delete(
                $imagePath,
            );
    }
}