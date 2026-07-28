<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\CategoryField;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CategoryDefaultFieldService
{
    /**
     * Ensure that one category has all required system fields.
     *
     * This operation is idempotent. Running it repeatedly does
     * not create duplicate default fields.
     *
     * @return Collection<int, CategoryField>
     */
    public function ensureForCategory(
        Category $category,
    ): Collection {
        return DB::transaction(
            function () use ($category): Collection {
                return collect(
                    $this->definitions(),
                )->map(
                        function (array $definition, ) use ($category, ): CategoryField {
                            $categoryField = CategoryField::query()
                                ->withTrashed()
                                ->firstOrNew([
                                    'category_id' => $category->id,
                                    'field_key' => $definition['field_key'],
                                ]);

                            if (
                                $categoryField->exists
                                && $categoryField->trashed()
                            ) {
                                $categoryField->restore();
                            }

                            /*
                             * System definitions are canonical.
                             *
                             * Running the backfill command also repairs
                             * system fields that were accidentally altered.
                             */
                            $categoryField->fill([
                                'category_id' => $category->id,
                                ...$definition,
                            ]);

                            $categoryField->save();

                            return $categoryField->refresh();
                        },
                    );
            },
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function definitions(): array
    {
        return [
            /*
             * Listing name
             */
            [
                'field_key' => 'name',
                'label' => 'Name',
                'data_type' => CategoryField::TYPE_TEXT,

                'is_required' => true,
                'is_filterable' => false,
                'is_searchable' => true,
                'is_sortable' => false,

                'unit_group' => null,

                'validation_rules' => [
                    'required',
                    'string',
                    'max:150',
                ],

                'ui_configuration' => [
                    'system' => true,
                    'locked' => true,

                    'component' => 'text',
                    'section' => 'basic_information',
                    'section_label' => 'Basic information',
                    'section_order' => 10,

                    'width' => 'full',
                    'placeholder' => 'Enter the listing name',

                    'show_on_card' => true,
                    'show_on_detail' => true,
                    'show_on_form' => true,
                ],

                'options' => null,

                'display_order' => 10,
                'status' => CategoryField::STATUS_ACTIVE,
            ],

            /*
             * Listing description
             */
            [
                'field_key' => 'description',
                'label' => 'Description',
                'data_type' => CategoryField::TYPE_TEXTAREA,

                'is_required' => true,
                'is_filterable' => false,
                'is_searchable' => true,
                'is_sortable' => false,

                'unit_group' => null,

                'validation_rules' => [
                    'required',
                    'string',
                    'max:5000',
                ],

                'ui_configuration' => [
                    'system' => true,
                    'locked' => true,

                    'component' => 'textarea',
                    'section' => 'basic_information',
                    'section_label' => 'Basic information',
                    'section_order' => 10,

                    'width' => 'full',
                    'rows' => 6,
                    'placeholder' => 'Describe the item or service',

                    'show_on_card' => false,
                    'show_on_detail' => true,
                    'show_on_form' => true,
                ],

                'options' => null,

                'display_order' => 20,
                'status' => CategoryField::STATUS_ACTIVE,
            ],

            /*
             * Listing image collection
             */
            [
                'field_key' => 'images',
                'label' => 'Images',
                'data_type' => CategoryField::TYPE_IMAGE_COLLECTION,

                'is_required' => true,
                'is_filterable' => false,
                'is_searchable' => false,
                'is_sortable' => false,

                'unit_group' => null,

                /*
                 * Rules for the collection itself.
                 */
                'validation_rules' => [
                    'required',
                    'array',
                    'min:1',
                    'max:12',
                ],

                'ui_configuration' => [
                    'system' => true,
                    'locked' => true,

                    'component' => 'image_collection',
                    'section' => 'images',
                    'section_label' => 'Images',
                    'section_order' => 20,

                    'width' => 'full',
                    'show_on_card' => true,
                    'show_on_detail' => true,
                    'show_on_form' => true,

                    'multiple' => true,
                    'minimum_files' => 1,
                    'maximum_files' => 12,

                    /*
                     * Each uploaded image can have its own
                     * user-defined description.
                     */
                    'allow_description' => true,
                    'description_label' => 'Image description',
                    'description_placeholder' => 'For example: Front, back, side or interior',
                    'description_max_length' => 120,

                    /*
                     * File validation configuration.
                     */
                    'accepted_extensions' => [
                        'jpg',
                        'jpeg',
                        'png',
                        'webp',
                    ],

                    'accepted_mime_types' => [
                        'image/jpeg',
                        'image/png',
                        'image/webp',
                    ],

                    'maximum_file_size_kb' => 5120,
                ],

                'options' => null,

                'display_order' => 30,
                'status' => CategoryField::STATUS_ACTIVE,
            ],
        ];
    }
}