<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryFieldRequest;
use App\Http\Requests\Admin\UpdateCategoryFieldRequest;
use App\Http\Resources\CategoryFieldResource;
use App\Models\Category;
use App\Models\CategoryField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CategoryFieldController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Public active fields for one category
    |--------------------------------------------------------------------------
    */

    public function publicForCategory(
        Category $category,
    ): AnonymousResourceCollection {
        $fields = CategoryField::query()
            ->forCategory($category->id)
            ->active()
            ->orderBy('display_order')
            ->orderBy('label')
            ->get();

        return CategoryFieldResource::collection(
            $fields,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Admin list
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

        $query = CategoryField::query()
            ->with([
                'category:id,name,slug',
            ]);

        $query->search(
            $request
                ->string('search')
                ->toString(),
        );

        if (
            $request->filled('category_id')
            && $request->input('category_id') !== 'all'
        ) {
            $query->where(
                'category_id',
                $request->input('category_id'),
            );
        }

        $status = $request
            ->string('status')
            ->toString();

        if (
            in_array(
                $status,
                [
                    CategoryField::STATUS_ACTIVE,
                    CategoryField::STATUS_INACTIVE,
                ],
                true,
            )
        ) {
            $query->where(
                'status',
                $status,
            );
        }

        $dataType = $request
            ->string('data_type')
            ->toString();

        if (
            $dataType !== ''
            && $dataType !== 'all'
            && in_array(
                $dataType,
                CategoryField::TYPES,
                true,
            )
        ) {
            $query->where(
                'data_type',
                $dataType,
            );
        }

        $categoryFields = $query
            ->orderBy('category_id')
            ->orderBy('display_order')
            ->orderBy('label')
            ->paginate($perPage)
            ->withQueryString();

        return CategoryFieldResource::collection(
            $categoryFields,
        );
    }

    public function store(
        StoreCategoryFieldRequest $request,
    ): JsonResponse {
        $categoryField = CategoryField::query()->create(
            $this->normaliseData(
                $request->validated(),
            ),
        );

        $categoryField->load([
            'category:id,name,slug',
        ]);

        return (
            new CategoryFieldResource(
                $categoryField,
            )
        )
            ->response()
            ->setStatusCode(
                Response::HTTP_CREATED,
            );
    }

    public function show(
        CategoryField $categoryField,
    ): CategoryFieldResource {
        $categoryField->load([
            'category:id,name,slug',
        ]);

        return new CategoryFieldResource(
            $categoryField,
        );
    }

    public function update(
        UpdateCategoryFieldRequest $request,
        CategoryField $categoryField,
    ): CategoryFieldResource {
        $this->ensureFieldIsEditable(
            $categoryField,
        );

        $categoryField->update(
            $this->normaliseData(
                $request->validated(),
            ),
        );

        $categoryField
            ->refresh()
            ->load([
                'category:id,name,slug',
            ]);

        return new CategoryFieldResource(
            $categoryField,
        );
    }

    public function updateStatus(
        Request $request,
        CategoryField $categoryField,
    ): CategoryFieldResource {
        $validated = $request->validate([
            'status' => [
                'required_without:is_active',
                'nullable',
                'string',

                Rule::in([
                    CategoryField::STATUS_ACTIVE,
                    CategoryField::STATUS_INACTIVE,
                ]),
            ],

            'is_active' => [
                'required_without:status',
                'nullable',
                'boolean',
            ],
        ]);

        $status = isset($validated['status'])
            ? $validated['status']
            : (
                (bool) $validated['is_active']
                ? CategoryField::STATUS_ACTIVE
                : CategoryField::STATUS_INACTIVE
            );

        /*
         * Name, description and images must always
         * remain active.
         */
        if (
            $categoryField->isLocked()
            && $status !== CategoryField::STATUS_ACTIVE
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'System category fields cannot be disabled.',
                ],
            ]);
        }

        $categoryField->update([
            'status' => $status,
        ]);

        $categoryField
            ->refresh()
            ->load([
                'category:id,name,slug',
            ]);

        return new CategoryFieldResource(
            $categoryField,
        );
    }

    public function destroy(
        CategoryField $categoryField,
    ): Response {
        if ($categoryField->isLocked()) {
            throw ValidationException::withMessages([
                'field' => [
                    'System category fields cannot be deleted.',
                ],
            ]);
        }

        $categoryField->delete();

        return response()->noContent();
    }

    private function ensureFieldIsEditable(
        CategoryField $categoryField,
    ): void {
        if (!$categoryField->isLocked()) {
            return;
        }

        throw ValidationException::withMessages([
            'field' => [
                'System category fields cannot be modified.',
            ],
        ]);
    }

    private function normaliseData(
        array $data,
    ): array {
        if (
            !in_array(
                $data['data_type'],
                CategoryField::OPTION_TYPES,
                true,
            )
        ) {
            $data['options'] = null;
        } else {
            $data['options'] = !empty($data['options'])
                ? array_values($data['options'])
                : null;
        }

        $data['validation_rules'] =
            !empty($data['validation_rules'])
            ? array_values(
                $data['validation_rules'],
            )
            : null;

        $data['ui_configuration'] =
            !empty($data['ui_configuration'])
            ? $data['ui_configuration']
            : null;

        return $data;
    }
}