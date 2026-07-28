<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryFieldResource extends JsonResource
{
    public function toArray(
        Request $request,
    ): array {
        return [
            'id' => $this->id,

            'category_id' =>
                $this->category_id,

            'category' => $this->when(
                $this->relationLoaded('category'),
                function (): ?array {
                    if ($this->category === null) {
                        return null;
                    }

                    return [
                        'id' => $this->category->id,
                        'name' => $this->category->name,
                        'slug' => $this->category->slug,
                    ];
                },
            ),

            'category_name' => $this->when(
                $this->relationLoaded('category'),
                fn(): ?string =>
                $this->category?->name,
            ),

            'field_key' =>
                $this->field_key,

            'label' =>
                $this->label,

            'data_type' =>
                $this->data_type,

            'is_required' =>
                (bool) $this->is_required,

            'is_filterable' =>
                (bool) $this->is_filterable,

            'is_searchable' =>
                (bool) $this->is_searchable,

            'is_sortable' =>
                (bool) $this->is_sortable,

            'unit_group' =>
                $this->unit_group,

            'validation_rules' =>
                array_values(
                    $this->validation_rules
                    ?? [],
                ),

            'ui_configuration' =>
                $this->ui_configuration
                ?? [],

            'options' =>
                array_values(
                    $this->options
                    ?? [],
                ),

            'display_order' =>
                (int) $this->display_order,

            'status' =>
                $this->status,

            /*
             * Convenient frontend flags derived from
             * ui_configuration.
             */
            'is_system' =>
                $this->isSystem(),

            'is_locked' =>
                $this->isLocked(),

            'created_at' =>
                $this->created_at
                        ?->toISOString(),

            'updated_at' =>
                $this->updated_at
                        ?->toISOString(),
        ];
    }
}