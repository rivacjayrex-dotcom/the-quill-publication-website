<?php

use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\SectionController;
use App\Http\Controllers\Api\V1\StaffArticleController;
use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/tokens', [TokenController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('tokens.store');
    Route::delete('/tokens/current', [TokenController::class, 'destroy'])
        ->middleware('auth:sanctum')
        ->name('tokens.destroy');

    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/articles/{article:slug}', [ArticleController::class, 'show'])->name('articles.show');

    Route::get('/sections', [SectionController::class, 'index'])->name('sections.index');
    Route::get('/sections/{section:slug}', [SectionController::class, 'show'])->name('sections.show');
    Route::get('/sections/{section:slug}/articles', [SectionController::class, 'articles'])
        ->name('sections.articles.index');

    Route::prefix('staff')->name('staff.')->middleware(['auth:sanctum', 'editorial'])->group(function () {
        Route::get('/articles', [StaffArticleController::class, 'index'])->name('articles.index');
        Route::post('/articles', [StaffArticleController::class, 'store'])->name('articles.store');
        Route::get('/articles/{article}', [StaffArticleController::class, 'show'])->name('articles.show');
        Route::match(['put', 'patch'], '/articles/{article}', [StaffArticleController::class, 'update'])
            ->name('articles.update');
        Route::delete('/articles/{article}', [StaffArticleController::class, 'destroy'])
            ->name('articles.destroy');
    });
});
