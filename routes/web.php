<?php

use App\Http\Controllers\EditorialActivityController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\StaffArticleController;
use App\Http\Controllers\StaffCalendarController;
use App\Http\Controllers\StaffDashboardController;
use App\Http\Controllers\StaffEditorialBoardController;
use App\Http\Controllers\StaffEditorialBoardMemberController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Controllers\StaffSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicationController::class, 'home'])->name('home');
Route::get('/search', [PublicationController::class, 'search'])->name('search');
Route::get('/section/{section:slug}', [PublicationController::class, 'section'])->name('sections.show');
Route::get('/story/{slug}', [PublicationController::class, 'story'])->name('stories.show');
Route::get('/editorial-board', [PublicationController::class, 'editorialBoard'])->name('editorial-board.index');

Route::middleware('guest')->group(function () {
    Route::get('/staff/login', [StaffSessionController::class, 'create'])->name('login');
    Route::post('/staff/login', [StaffSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'editorial'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', StaffDashboardController::class)->name('dashboard');
    Route::post('/logout', [StaffSessionController::class, 'destroy'])->name('logout');
    Route::get('/posts', [StaffArticleController::class, 'index'])->name('posts.index');
    Route::get('/calendar', StaffCalendarController::class)->name('calendar');
    Route::get('/activity', [EditorialActivityController::class, 'index'])->name('activity.index');
    Route::resource('editorial-boards', StaffEditorialBoardController::class)
        ->parameters(['editorial-boards' => 'editorialBoard'])
        ->except(['destroy']);
    Route::get('/editorial-boards/{editorialBoard}/members/create', [StaffEditorialBoardMemberController::class, 'create'])
        ->name('editorial-boards.members.create');
    Route::post('/editorial-boards/{editorialBoard}/members', [StaffEditorialBoardMemberController::class, 'store'])
        ->name('editorial-boards.members.store');
    Route::put('/editorial-boards/{editorialBoard}/members/reorder', [StaffEditorialBoardMemberController::class, 'reorder'])
        ->name('editorial-boards.members.reorder');
    Route::get('/editorial-boards/{editorialBoard}/members/{member}/edit', [StaffEditorialBoardMemberController::class, 'edit'])
        ->name('editorial-boards.members.edit');
    Route::put('/editorial-boards/{editorialBoard}/members/{member}', [StaffEditorialBoardMemberController::class, 'update'])
        ->name('editorial-boards.members.update');
    Route::delete('/editorial-boards/{editorialBoard}/members/{member}', [StaffEditorialBoardMemberController::class, 'destroy'])
        ->name('editorial-boards.members.destroy');
    Route::get('/articles/create', [StaffArticleController::class, 'create'])->name('articles.create');
    Route::post('/articles', [StaffArticleController::class, 'store'])->name('articles.store');
    Route::get('/articles/{article}/edit', [StaffArticleController::class, 'edit'])->name('articles.edit');
    Route::put('/articles/{article}', [StaffArticleController::class, 'update'])->name('articles.update');
    Route::delete('/articles/{article}', [StaffArticleController::class, 'destroy'])->name('articles.destroy');
    Route::get('/settings', [StaffSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [StaffSettingsController::class, 'update'])->name('settings.update');
});
