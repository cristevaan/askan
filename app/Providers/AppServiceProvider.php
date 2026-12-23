<?php

namespace App\Providers;

use App\Models\TicketAttachment;
use App\Policies\AttachmentPolicy;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(TicketAttachment::class, AttachmentPolicy::class);
    }
}
