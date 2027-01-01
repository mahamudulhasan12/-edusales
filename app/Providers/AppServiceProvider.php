<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\SocialLink;
use Illuminate\Support\Facades\Auth;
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

            $cartQuery = CartItem::query();
            if (Auth::check()) {
                $cartQuery->where('user_id', Auth::id());
            } else {
                $sessionId = session('cart_session_id');
                if (! is_string($sessionId)) {
                    $sessionId = session()->getId();
                }

                $cartQuery->where('session_id', $sessionId);
            }

            $view->with('cartCount', (int) $cartQuery->sum('quantity'));
        });
    }
}
