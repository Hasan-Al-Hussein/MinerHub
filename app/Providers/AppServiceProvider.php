<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Pool changes: 5 per minute per authenticated user (counts every attempt, including rejected ones).
        RateLimiter::for('pool-updates', fn (Request $request) => Limit::perMinute(5)->by('pool|'.$request->user()?->id));

        RateLimiter::for('avatar-uploads', fn (Request $request) => Limit::perMinute(10)->by('avatar|'.$request->user()?->id));
    }
}
