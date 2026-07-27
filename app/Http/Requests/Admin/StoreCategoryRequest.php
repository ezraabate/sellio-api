<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = trim(
            (string) $this->input('name', ''),
        );

        $submittedSlug = trim(
            (string) $this->input('slug', ''),
        );

        $slugSource = $submittedSlug !== ''
            ? $submittedSlug
            : $name;

        $submittedColor = trim(
            (string) $this->input(
                'color',
                '#64748B',
            ),
        );

        $this->merge([
            'parent_id' => $this->normalizeNullableString(
                $this->input('parent_id'),
            ),

            'name' => $name,

            'slug' => Str::slug(
                $slugSource,
            ),

            'description' => $this->normalizeNullableString(
                $this->input('description'),
            ),

            'icon' => $this->normalizeNullableString(
                $this->input('icon'),
            ),

            'color' => strtoupper(
                $submittedColor,
            ),

            'is_active' => $this->has('is_active')
                ? $this->boolean('is_active')
                : true,

            'display_order' => $this->input(
                'display_order',
                0,
            ),

            'remove_image' => $this->has('remove_image')
                ? $this->boolean('remove_image')
                : false,
        ]);
    }

    public function rules(): array
    {
        return [
            'parent_id' => [
                'nullable',
                'uuid',

                Rule::exists(
                    'categories',
                    'id',
                )->whereNull('deleted_at'),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'slug' => [
                'required',
                'string',
                'max:180',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',

                Rule::unique(
                    'categories',
                    'slug',
                )->whereNull('deleted_at'),
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'icon' => [
                'nullable',
                'string',
                'max:100',
            ],

            'image' => [
                'nullable',

                File::image()
                    ->max(5 * 1024),
            ],

            'remove_image' => [
                'required',
                'boolean',
            ],

            'color' => [
                'required',
                'string',
                'size:7',
                'hex_color',
                'regex:/^#[0-9A-F]{6}$/',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],

            'display_order' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'parent_id.uuid' =>
                'The selected parent category is invalid.',

            'parent_id.exists' =>
                'The selected parent category does not exist.',

            'slug.regex' =>
                'The slug may contain lowercase letters, numbers, and hyphens only.',

            'slug.unique' =>
                'Another category is already using this slug.',

            'image.image' =>
                'The category image must be a valid image file.',

            'image.max' =>
                'The category image may not be larger than 5 MB.',

            'color.hex_color' =>
                'Select a valid hexadecimal colour.',

            'color.regex' =>
                'The colour must use the format #RRGGBB.',

            'display_order.min' =>
                'The display order cannot be negative.',
        ];
    }

    private function normalizeNullableString(
        mixed $value,
    ): ?string {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === ''
            ? null
            : $value;
    }
}