<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\TicketRepository::class,
            \App\Repositories\DummyTicketRepository::class
        );
    }

    public function boot(): void
    {
        //
    }
}