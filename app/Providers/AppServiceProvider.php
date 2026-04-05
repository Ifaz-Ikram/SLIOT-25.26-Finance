<?php

namespace App\Providers;

use App\Models\Expense;
use App\Models\ExpenseDetail;
use App\Models\Payment;
use App\Policies\ExpenseDetailPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\PaymentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);
        $appUrl = config('app.url');
        if ($appUrl) {
            URL::forceRootUrl(rtrim($appUrl, '/'));
            if (parse_url($appUrl, PHP_URL_SCHEME) === 'https') {
                URL::forceScheme('https');
            }
        }

        // Register Policies
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(ExpenseDetail::class, ExpenseDetailPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
    }
}
