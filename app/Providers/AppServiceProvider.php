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
        // Per IP. LoginRequest also allows only 5 failures per email and IP.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)
            ->by($request->ip())
            ->response(fn (Request $request, array $headers) => back()->withErrors([
                'email' => "Too many attempts. Try again in {$headers['Retry-After']} seconds.",
            ])));

        RateLimiter::for('imports', fn (Request $request) => Limit::perMinute(5)
            ->by($request->user()->id)
            ->response(fn (Request $request, array $headers) => back()->withErrors([
                'file' => "Too many uploads. Try again in {$headers['Retry-After']} seconds.",
            ])));
    }
}
