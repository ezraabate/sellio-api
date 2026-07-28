<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\CategoryField;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCategoryFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $label = trim(
            (string) $this->input(
                'label',
                $this->input('name', ''),
            ),
        );

        $fieldKey = trim(
            (string) $this->input(
                'field_key',
                $this->input('key', ''),
            ),
        );

        if ($fieldKey === '') {
            $fieldKey = Str::slug(
                $label,
                '_',
            );
        }

        $status = CategoryField::STATUS_ACTIVE;

        if ($this->has('status')) {
            $status = (string) $this->input(
                'status',
            );
        } elseif ($this->has('is_active')) {
            $status = $this->boolean('is_active')
                ? CategoryField::STATUS_ACTIVE
                : CategoryField::STATUS_INACTIVE;
        } elseif ($this->has('isActive')) {
            $status = filter_var(
                $this->input('isActive'),
                FILTER_VALIDATE_BOOLEAN,
            )
                ? CategoryField::STATUS_ACTIVE
                : CategoryField::STATUS_INACTIVE;
        }

        $this->merge([
            'category_id' => trim(
                (string) $this->input(
                    'category_id',
                    $this->input('categoryId', ''),
                ),
            ),

            'field_key' => Str::slug(
                $fieldKey,
                '_',
            ),

            'label' => $label,

            'data_type' => trim(
                (string) $this->input(
                    'data_type',
                    $this->input('type', ''),
                ),
            ),

            'is_required' => $this->resolveBoolean(
                'is_required',
                'isRequired',
            ),

            'is_filterable' => $this->resolveBoolean(
                'is_filterable',
                'isFilterable',
            ),

            'is_searchable' => $this->resolveBoolean(
                'is_searchable',
                'isSearchable',
            ),

            'is_sortable' => $this->resolveBoolean(
                'is_sortable',
                'isSortable',
            ),

            'unit_group' => $this->nullableString(
                $this->input(
                    'unit_group',
                    $this->input('unitGroup'),
                ),
            ),

            'validation_rules' => $this->normaliseStringArray(
                $this->input(
                    'validation_rules',
                    $this->input('validationRules', []),
                ),
            ),

            'ui_configuration' => $this->normaliseArray(
                $this->input(
                    'ui_configuration',
                    $this->input('uiConfiguration', []),
                ),
            ),

            'options' => $this->normaliseStringArray(
                $this->input(
                    'options',
                    [],
                ),
            ),

            'display_order' => (int) $this->input(
                'display_order',
                $this->input('displayOrder', 0),
            ),

            'status' => $status,
        ]);
    }

    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'uuid',

                Rule::exists(
                    'categories',
                    'id',
                )->where(
                        fn(Builder $query): Builder =>
                        $query->whereNull(
                            'deleted_at',
                        ),
                    ),
            ],

            'field_key' => [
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
                )->where(
                        fn(Builder $query): Builder =>
                        $query
                            ->where(
                                'category_id',
                                $this->input('category_id'),
                            )
                            ->whereNull('deleted_at'),
                    ),
            ],

            'label' => [
                'required',
                'string',
                'max:150',
            ],

            'data_type' => [
                'required',
                'string',

                Rule::in(
                    CategoryField::ADMIN_CREATABLE_TYPES,
                ),
            ],

            'is_required' => [
                'required',
                'boolean',
            ],

            'is_filterable' => [
                'required',
                'boolean',
            ],

            'is_searchable' => [
                'required',
                'boolean',
            ],

            'is_sortable' => [
                'required',
                'boolean',
            ],

            'unit_group' => [
                'nullable',
                'string',
                'max:50',
            ],

            'validation_rules' => [
                'nullable',
                'array',
                'max:50',
            ],

            'validation_rules.*' => [
                'required',
                'string',
                'max:255',
                'distinct:strict',
            ],

            'ui_configuration' => [
                'nullable',
                'array',
            ],

            'options' => [
                'nullable',
                'array',
                'max:100',
            ],

            'options.*' => [
                'required',
                'string',
                'max:150',
                'distinct:strict',
            ],

            'display_order' => [
                'required',
                'integer',
                'min:0',
                'max:999999',
            ],

            'status' => [
                'required',
                'string',

                Rule::in([
                    CategoryField::STATUS_ACTIVE,
                    CategoryField::STATUS_INACTIVE,
                ]),
            ],
        ];
    }

    public function withValidator(
        Validator $validator,
    ): void {
        $validator->after(
            function (Validator $validator): void {
                if (
                    !in_array(
                        $this->input('data_type'),
                        CategoryField::OPTION_TYPES,
                        true,
                    )
                ) {
                    return;
                }

                $options = $this->input(
                    'options',
                    [],
                );

                if (
                    !is_array($options)
                    || count($options) < 2
                ) {
                    $validator
                        ->errors()
                        ->add(
                            'options',
                            'This field type requires at least two options.',
                        );
                }
            },
        );
    }

    public function messages(): array
    {
        return [
            'category_id.required' =>
                'Select a category.',

            'category_id.exists' =>
                'The selected category does not exist.',

            'field_key.not_in' =>
                'This field key is reserved for a system field.',

            'field_key.unique' =>
                'This field key is already used in the selected category.',

            'data_type.in' =>
                'Select a supported custom field type.',
        ];
    }

    private function resolveBoolean(
        string $snakeCaseKey,
        string $camelCaseKey,
    ): bool {
        if ($this->has($snakeCaseKey)) {
            return $this->boolean(
                $snakeCaseKey,
            );
        }

        return filter_var(
            $this->input(
                $camelCaseKey,
                false,
            ),
            FILTER_VALIDATE_BOOLEAN,
        );
    }

    private function normaliseStringArray(
        mixed $value,
    ): array {
        if (is_string($value)) {
            $value = preg_split(
                '/\r\n|\r|\n/',
                $value,
            );
        }

        if (!is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $item) {
            if (!is_string($item)) {
                continue;
            }

            $item = trim($item);

            if (
                $item !== ''
                && !in_array(
                    $item,
                    $result,
                    true,
                )
            ) {
                $result[] = $item;
            }
        }

        return $result;
    }

    private function normaliseArray(
        mixed $value,
    ): array {
        return is_array($value)
            ? $value
            : [];
    }

    private function nullableString(
        mixed $value,
    ): ?string {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== ''
            ? $value
            : null;
    }
}