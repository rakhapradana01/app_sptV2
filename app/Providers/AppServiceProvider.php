<?php

namespace App\Providers;

use App\Helpers\TahunHelper;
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
        View::composer('layouts.app-header', function ($view) {
            $defaultYears = range((int) date('Y') - 1, (int) date('Y') + 1);
            $yearsWithData = TahunHelper::yearsWithData();
            $deletableYears = collect(TahunHelper::customYears())
                ->reject(fn($y) => in_array((int) $y, $defaultYears, true) || in_array((int) $y, $yearsWithData, true))
                ->values()
                ->all();

            $view->with('activeTahunGlobal', TahunHelper::activeYear());
            $view->with('availableTahunGlobal', TahunHelper::availableYears());
            $view->with('deletableTahunGlobal', $deletableYears);
        });
    }
}
