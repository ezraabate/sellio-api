<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategoryField extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'field_key',
        'label',
        'data_type',
        'is_required',
        'is_filterable',
        'is_searchable',
        'is_sortable',
        'unit_group',
        'validation_rules',
        'ui_configuration',
        'options',
        'display_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_filterable' => 'boolean',
            'is_searchable' => 'boolean',
            'is_sortable' => 'boolean',

            'validation_rules' => 'array',
            'ui_configuration' => 'array',
            'options' => 'array',

            'display_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            related: Category::class,
            foreignKey: 'category_id',
        );
    }
}