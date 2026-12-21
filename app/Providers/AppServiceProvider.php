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
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Pagination\Paginator::defaultView('pagination.custom');
        \Illuminate\Pagination\Paginator::defaultSimpleView('pagination.custom');

        View::composer('layouts.app', function ($view) {
            $user = Auth::user();

            $sidebarDvrs = $user
                ? \App\Models\Dvr::query()
                    ->select('id', 'unit_id', 'nama')
                    ->whereHas('unit', function ($query) use ($user) {
                        if ($user->isSuperadmin()) {
                            return;
                        }
                        if ($user->unit_id !== null) {
                            $query->where('id', $user->unit_id);
                        } else {
                            $query->whereIn('kategori', $user->allowedUnitCategories()->all());
                        }
                    })
                    ->with('unit:id,nama,kategori')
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
