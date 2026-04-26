<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Transaction;
use App\Policies\TransactionPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Transaction::class, TransactionPolicy::class);

        RateLimiter::for('api', static fn (Request $request) => Limit::perMinute(60)
            ->by(optional($request->user())->id ?: $request->ip()));

        RateLimiter::for('withdraw', static fn (Request $request) => [
            Limit::perMinute(5)->by('user:'.optional($request->user())->id),
            Limit::perMinute(20)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('auth', static fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
