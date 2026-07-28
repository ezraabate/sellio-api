<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Category;
use App\Services\CategoryDefaultFieldService;

final class CategoryObserver
{
    public function __construct(
        private readonly CategoryDefaultFieldService $defaultFieldService,
    ) {
    }

    /*
     * Automatically create default fields whenever
     * a new category is created.
     */
    public function created(
        Category $category,
    ): void {
        $this->defaultFieldService
            ->ensureForCategory($category);
    }

    /*
     * Restore or repair system fields when a
     * soft-deleted category is restored.
     */
    public function restored(
        Category $category,
    ): void {
        $this->defaultFieldService
            ->ensureForCategory($category);
    }
}