<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategoryField extends Model
{
    use HasUuids;
    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const TYPE_TEXT = 'text';
    public const TYPE_TEXTAREA = 'textarea';
    public const TYPE_INTEGER = 'integer';
    public const TYPE_DECIMAL = 'decimal';
    public const TYPE_BOOLEAN = 'boolean';
    public const TYPE_DATE = 'date';
    public const TYPE_DATETIME = 'datetime';
    public const TYPE_SELECT = 'select';
    public const TYPE_MULTISELECT = 'multiselect';
    public const TYPE_RADIO = 'radio';
    public const TYPE_CHECKBOX = 'checkbox';

    /*
     * Reserved system type used by the default images field.
     *
     * It is not available when an administrator creates
     * ordinary custom category fields.
     */
    public const TYPE_IMAGE_COLLECTION = 'image_collection';

    public const TYPES = [
        self::TYPE_TEXT,
        self::TYPE_TEXTAREA,
        self::TYPE_INTEGER,
        self::TYPE_DECIMAL,
        self::TYPE_BOOLEAN,
        self::TYPE_DATE,
        self::TYPE_DATETIME,
        self::TYPE_SELECT,
        self::TYPE_MULTISELECT,
        self::TYPE_RADIO,
        self::TYPE_CHECKBOX,
        self::TYPE_IMAGE_COLLECTION,
    ];

    public const ADMIN_CREATABLE_TYPES = [
        self::TYPE_TEXT,
        self::TYPE_TEXTAREA,
        self::TYPE_INTEGER,
        self::TYPE_DECIMAL,
        self::TYPE_BOOLEAN,
        self::TYPE_DATE,
        self::TYPE_DATETIME,
        self::TYPE_SELECT,
        self::TYPE_MULTISELECT,
        self::TYPE_RADIO,
        self::TYPE_CHECKBOX,
    ];

    public const OPTION_TYPES = [
        self::TYPE_SELECT,
        self::TYPE_MULTISELECT,
        self::TYPE_RADIO,
        self::TYPE_CHECKBOX,
    ];

    public const RESERVED_FIELD_KEYS = [
        'name',
        'description',
        'images',
    ];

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
            Category::class,
            'category_id',
        );
    }

    public function scopeActive(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_ACTIVE,
        );
    }

    public function scopeForCategory(
        Builder $query,
        string $categoryId,
    ): Builder {
        return $query->where(
            'category_id',
            $categoryId,
        );
    }

    public function scopeSearch(
        Builder $query,
        ?string $search,
    ): Builder {
        $search = trim(
            (string) $search,
        );

        if ($search === '') {
            return $query;
        }

        return $query->where(
            function (Builder $builder) use ($search): void {
                $builder
                    ->where(
                        'label',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'field_key',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhereHas(
                        'category',
                        function (Builder $categoryQuery) use ($search): void {
                            $categoryQuery->where(
                                'name',
                                'like',
                                "%{$search}%",
                            );
                        },
                    );
            },
        );
    }

    public function usesOptions(): bool
    {
        return in_array(
            $this->data_type,
            self::OPTION_TYPES,
            true,
        );
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isSystem(): bool
    {
        return (bool) (
            $this->ui_configuration['system']
            ?? false
        );
    }

    public function isLocked(): bool
    {
        return (bool) (
            $this->ui_configuration['locked']
            ?? false
        );
    }
}