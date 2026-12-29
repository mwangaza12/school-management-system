<?php

namespace App\Providers;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Keeps the tenant (school) context in sync with authentication state so a
 * user can only ever see their own school's data.
 */
class TenantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Laravel fires "Illuminate\Auth\Events\Login" / "Logout".
        Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            /** @var User $user */
            $user = $event->user;
            TenantContext::set($user->school);
        });

        Event::listen(\Illuminate\Auth\Events\Logout::class, function () {
            TenantContext::forget();
        });
    }
}

