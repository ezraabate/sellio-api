<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Admin\CategoryController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\CategoryFieldController;

Route::prefix('v1')->name('v1.')->group(function (): void {
    /*
    |--------------------------------------------------------------------------
    | Public customer routes
    |--------------------------------------------------------------------------
    */

    Route::get('categories', [CategoryController::class, 'publicIndex'])->name('categories.index');
    Route::get('categories/{category}/fields', [CategoryFieldController::class, 'publicForCategory'])->name('categories.fields');

    /*
    |--------------------------------------------------------------------------
    | Administrator routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')->name('admin.')->group(function (): void {
        /*
         * Categories
         */


        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/{category}', [CategoryController::class, 'show'])->name('categories.show');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('categories.patch');
        Route::patch('categories/{category}/status', [CategoryController::class, 'updateStatus'])->name('categories.status');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');


        /*
         * Category fields
         */

        Route::get('category-fields', [CategoryFieldController::class, 'index'])->name('category-fields.index');
        Route::post('category-fields', [CategoryFieldController::class, 'store'])->name('category-fields.store');
        Route::get('category-fields/{categoryField}', [CategoryFieldController::class, 'show'])->name('category-fields.show');
        Route::put('category-fields/{categoryField}', [CategoryFieldController::class, 'update'])->name('category-fields.update');
        Route::patch('category-fields/{categoryField}', [CategoryFieldController::class, 'update'])->name('category-fields.patch');
        Route::patch('category-fields/{categoryField}/status', [CategoryFieldController::class, 'updateStatus'])->name('category-fields.status');
        Route::delete('category-fields/{categoryField}', [CategoryFieldController::class, 'destroy'])->name('category-fields.destroy');
    });
});