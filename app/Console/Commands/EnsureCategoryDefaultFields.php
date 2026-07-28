<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Category;
use App\Services\CategoryDefaultFieldService;
use Illuminate\Console\Command;

class EnsureCategoryDefaultFields extends Command
{
    protected $signature = 'categories:ensure-default-fields
                            {--category= : Process only one category UUID}';

    protected $description =
        'Create or repair the default name, description and images fields for categories.';

    public function handle(
        CategoryDefaultFieldService $defaultFieldService,
    ): int {
        $categoryId = $this->option(
            'category',
        );

        $query = Category::query()
            ->orderBy('id');

        if (
            is_string($categoryId)
            && trim($categoryId) !== ''
        ) {
            $query->where(
                'id',
                trim($categoryId),
            );
        }

        $categories = $query->get();

        if ($categories->isEmpty()) {
            $this->warn(
                'No categories were found.',
            );

            return self::SUCCESS;
        }

        $processed = 0;

        foreach ($categories as $category) {
            $fields = $defaultFieldService
                ->ensureForCategory($category);

            $processed++;

            $this->line(
                sprintf(
                    '%s: ensured %d default fields.',
                    $category->name,
                    $fields->count(),
                ),
            );
        }

        $this->newLine();

        $this->info(
            sprintf(
                'Processed %d categories.',
                $processed,
            ),
        );

        return self::SUCCESS;
    }
}