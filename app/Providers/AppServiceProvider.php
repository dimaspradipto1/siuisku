<?php

namespace App\Providers;

use App\Models\Modul;
use App\Services\HeaderNotificationService;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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
        Carbon::setLocale('id');
        Paginator::useBootstrapFive();

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer(['layouts.dashboard.header', 'layouts.dashboard.template'], function ($view): void {
            $headerModules = Auth::check()
                ? Auth::user()->accessibleModules()
                : (Schema::hasTable('moduls')
                    ? Modul::query()->where('is_active', true)->orderBy('urutan')->orderBy('id')->get()
                    : collect());

            $notificationData = app(HeaderNotificationService::class)->forUser(Auth::user(), 8);

            $view->with('headerModules', $headerModules);
            $view->with('headerNotifications', $notificationData['items']);
            $view->with('headerUnreadNotificationCount', $notificationData['unread_count']);
        });

        View::composer('layouts.dashboard.sidebar', function ($view): void {
            $sidebarCutiIzinNotif = app(HeaderNotificationService::class)->sidebarCutiIzinCounts(Auth::user());
            $view->with('sidebarCutiIzinNotif', $sidebarCutiIzinNotif);
        });
    }
}
