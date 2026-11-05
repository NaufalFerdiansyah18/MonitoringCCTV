<?php

namespace App\Providers;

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
        \Illuminate\Pagination\Paginator::defaultView('pagination.custom');
        \Illuminate\Pagination\Paginator::defaultSimpleView('pagination.custom');

        View::composer('layouts.app', function ($view) {
            $user = Auth::user();

            $sidebarDvrs = $user
                ? \App\Models\Dvr::query()
                    ->whereHas('unit', function ($query) use ($user) {
                        $query->whereIn('kategori', $user->allowedUnitCategories()->all());
                    })
                    ->with('unit')
                    ->withCount('cameras')
                    ->orderBy('nama')
                    ->get()
                : collect();

            $view->with([
                'sidebarDvrs' => $sidebarDvrs,
            ]);
        });
    }
}
