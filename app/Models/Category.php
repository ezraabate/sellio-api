<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'icon',
        'image',
        'color',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            related: self::class,
            foreignKey: 'parent_id',
        );
    }

    public function children(): HasMany
    {
        return $this->hasMany(
            related: self::class,
            foreignKey: 'parent_id',
        )
            ->orderBy('display_order')
            ->orderBy('name');
    }

    /*
     * Customer-side active children.
     *
     * This relationship recursively loads only active
     * descendants under each active category.
     */
    public function activeChildren(): HasMany
    {
        return $this->hasMany(
            related: self::class,
            foreignKey: 'parent_id',
        )
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->with('activeChildren');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(
            CategoryField::class,
            'category_id',
        )
            ->orderBy('display_order')
            ->orderBy('label');
    }

    /*
    |--------------------------------------------------------------------------
    | Query scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(
        Builder $query,
    ): Builder {
        return $query->where(
            'is_active',
            true,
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

        $searchValue = "%{$search}%";

        return $query->where(
            function (Builder $builder, ) use ($searchValue, ): void {
                $builder
                    ->where(
                        'name',
                        'like',
                        $searchValue,
                    )
                    ->orWhere(
                        'slug',
                        'like',
                        $searchValue,
                    )
                    ->orWhere(
                        'description',
                        'like',
                        $searchValue,
                    )
                    ->orWhereHas(
                        'parent',
                        function (Builder $parentQuery, ) use ($searchValue, ): void {
                            $parentQuery->where(
                                'name',
                                'like',
                                $searchValue,
                            );
                        },
                    );
            },
        );
    }
}