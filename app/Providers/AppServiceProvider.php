<?php

namespace App\Providers;

use App\Repositories\EloquentTicketRepository;
use App\Repositories\TicketRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TicketRepository::class, EloquentTicketRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
