<?php

namespace App\Providers;

use App\Models\User;
use App\Models\ZoomBooking;
use App\Observers\ZoomBookingObserver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        ZoomBooking::observe(ZoomBookingObserver::class);

        Gate::define('access-booking', fn (User $user, ZoomBooking $booking): bool => $user->isAdmin() || $booking->user_id === $user->id);

        // Paksa skema HTTPS jika diakses melalui tunneling/reverse proxy (ngrok, cloudflare, SSL)
        if (
            request()->isSecure() ||
            request()->header('x-forwarded-proto') === 'https' ||
            request()->header('x-forwarded-ssl') === 'on' ||
            str_contains(config('app.url'), 'https://')
        ) {
            URL::forceScheme('https');
        }
    }
}
