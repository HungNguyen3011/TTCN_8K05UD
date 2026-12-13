<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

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
        View::composer('partials.header', function (BladeView $view): void {
            if (!array_key_exists('navigationCategories', $view->getData())) {
                $view->with('navigationCategories', Category::query()
                    ->orderBy('TENDANHMUC')
                    ->get(['MADANHMUC', 'TENDANHMUC']));
            }
        });
    }
}
