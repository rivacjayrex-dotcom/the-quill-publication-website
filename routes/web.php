<?php

use App\Http\Controllers\PublicationController;
use App\Http\Controllers\StaffArticleController;
use App\Http\Controllers\StaffDashboardController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Controllers\StaffSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicationController::class, 'home'])->name('home');
Route::get('/search', [PublicationController::class, 'search'])->name('search');
Route::get('/section/{section:slug}', [PublicationController::class, 'section'])->name('sections.show');
Route::get('/story/{slug}', [PublicationController::class, 'story'])->name('stories.show');

Route::middleware('guest')->group(function () {
    Route::get('/staff/login', [StaffSessionController::class, 'create'])->name('login');
    Route::post('/staff/login', [StaffSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'editorial'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', StaffDashboardController::class)->name('dashboard');
    Route::post('/logout', [StaffSessionController::class, 'destroy'])->name('logout');
    Route::get('/posts', [StaffArticleController::class, 'index'])->name('posts.index');
    Route::get('/articles/create', [StaffArticleController::class, 'create'])->name('articles.create');
    Route::post('/articles', [StaffArticleController::class, 'store'])->name('articles.store');
    Route::get('/articles/{article}/edit', [StaffArticleController::class, 'edit'])->name('articles.edit');
    Route::put('/articles/{article}', [StaffArticleController::class, 'update'])->name('articles.update');
    Route::delete('/articles/{article}', [StaffArticleController::class, 'destroy'])->name('articles.destroy');
    Route::get('/settings', [StaffSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [StaffSettingsController::class, 'update'])->name('settings.update');
});
