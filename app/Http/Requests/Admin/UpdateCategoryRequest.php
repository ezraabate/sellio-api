<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\CategoryField;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

class UpdateCategoryFieldRequest extends StoreCategoryFieldRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $categoryField = $this->route(
            'categoryField',
        );

        $categoryFieldId =
            $categoryField instanceof CategoryField
            ? $categoryField->getKey()
            : $categoryField;

        $rules['field_key'] = [
            'required',
            'string',
            'max:100',
            'alpha_dash:ascii',

            Rule::notIn(
                CategoryField::RESERVED_FIELD_KEYS,
            ),

            Rule::unique(
                'category_fields',
                'field_key',
            )
                ->where(
                    fn(Builder $query): Builder =>
                    $query
                        ->where(
                            'category_id',
                            $this->input('category_id'),
                        )
                        ->whereNull('deleted_at'),
                )
                ->ignore(
                    $categoryFieldId,
                    'id',
                ),
        ];

        return $rules;
    }
}