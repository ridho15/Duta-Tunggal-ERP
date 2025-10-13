<?php

namespace App\Providers;

use App\Events\TransferPosted;
use App\Listeners\AutoCreateBankReconciliation;
use Illuminate\Support\ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        Login::class => [
            LogSuccessfulLogin::class,
        ],
        Logout::class => [
            LogLogout::class
        ],
        TransferPosted::class => [
            AutoCreateBankReconciliation::class,
        ],
    ];
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
