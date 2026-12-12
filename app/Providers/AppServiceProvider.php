<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Section;
use App\Policies\ArticlePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Article::class, ArticlePolicy::class);

        View::composer('layouts.publication', function ($view) {
            $sections = Section::query()
                ->whereIn('slug', Section::NAVIGATION_SLUGS)
                ->get()
                ->sortBy(fn (Section $section) => array_search($section->slug, Section::NAVIGATION_SLUGS, true))
                ->values();

            $view->with('navSections', $sections);
        });
    }
}
