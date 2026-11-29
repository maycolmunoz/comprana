<?php

namespace App\Providers;

use App\Events\OrderPaid;
use App\Listeners\GenerateInvoiceListener;
use App\Listeners\SendEmailOrderListener;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Event;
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
        Event::listen(OrderPaid::class, GenerateInvoiceListener::class);
        Event::listen(OrderPaid::class, SendEmailOrderListener::class);

        Table::configureUsing(function (Table $table): void {
            $table
                ->defaultSort('id', 'desc')
                ->paginated([10, 25, 50, 100]);
        });
    }
}
