<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Admin\CategoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public customer category routes
|--------------------------------------------------------------------------
|
| This endpoint returns only active categories as
| a recursively nested category tree.
|
*/

Route::get(
    'categories',
    [
        CategoryController::class,
        'publicIndex',
    ],
)->name('categories.public.index');

/*
|--------------------------------------------------------------------------
| Administrator category routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->group(function (): void {
        Route::patch(
            'categories/{category}/status',
            [
                CategoryController::class,
                'updateStatus',
            ],
        );

        Route::apiResource(
            'categories',
            CategoryController::class,
        );
    });