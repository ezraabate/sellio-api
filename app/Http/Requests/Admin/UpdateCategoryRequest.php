<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $routeCategory = $this->route(
            'category',
        );

        $categoryId = $routeCategory instanceof Category
            ? $routeCategory->getKey()
            : (string) $routeCategory;

        $rules['slug'] = [
            'required',
            'string',
            'max:180',
            'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',

            Rule::unique(
                'categories',
                'slug',
            )
                ->ignore($categoryId)
                ->whereNull('deleted_at'),
        ];

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    $validator
                        ->errors()
                        ->has('parent_id')
                ) {
                    return;
                }

                $category = $this->route(
                    'category',
                );

                if (!$category instanceof Category) {
                    return;
                }

                $newParentId = $this->input(
                    'parent_id',
                );

                if ($newParentId === null) {
                    return;
                }

                if ($newParentId === $category->id) {
                    $validator->errors()->add(
                        'parent_id',
                        'A category cannot be its own parent.',
                    );

                    return;
                }

                $candidate = Category::query()
                    ->select([
                        'id',
                        'parent_id',
                    ])
                    ->find($newParentId);

                $visitedIds = [];

                while ($candidate !== null) {
                    if (
                        $candidate->id
                        === $category->id
                    ) {
                        $validator->errors()->add(
                            'parent_id',
                            'A child category cannot be selected as the parent.',
                        );

                        return;
                    }

                    if (
                        isset(
                        $visitedIds[$candidate->id],
                    )
                    ) {
                        $validator->errors()->add(
                            'parent_id',
                            'The selected category hierarchy contains a circular reference.',
                        );

                        return;
                    }

                    $visitedIds[$candidate->id] = true;

                    if (
                        $candidate->parent_id
                        === null
                    ) {
                        break;
                    }

                    $candidate = Category::query()
                        ->select([
                            'id',
                            'parent_id',
                        ])
                        ->find(
                            $candidate->parent_id,
                        );
                }
            },
        ];
    }
}