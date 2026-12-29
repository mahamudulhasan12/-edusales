<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\SocialLink;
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
        View::composer('store.layout', function ($view): void {
            $view->with('navCategories', Category::where('is_active', true)->orderBy('name')->get());
            $view->with('socialLinks', SocialLink::query()->find(1));
        });
    }
}
