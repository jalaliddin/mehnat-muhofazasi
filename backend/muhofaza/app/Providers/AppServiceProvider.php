<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
        // Butun sinf bitta IP orqali chiqadi, shuning uchun cheklov IP bo'yicha emas, token bo'yicha.
        RateLimiter::for('proctoring-snapshots', fn (Request $request) => Limit::perMinute(20)->by('snap:'.$request->route('token')));
        RateLimiter::for('proctoring-events', fn (Request $request) => Limit::perMinute(60)->by('ev:'.$request->route('token')));

        // Faolsizlantirilgan foydalanuvchining mavjud tokenlari ham ishlamaydi.
        Sanctum::authenticateAccessTokensUsing(
            fn ($token, bool $isValid) => $isValid && (bool) $token->tokenable?->is_active
        );
    }
}
