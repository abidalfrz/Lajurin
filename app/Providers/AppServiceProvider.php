<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $request = $this->app->make('request');
        $isLocalProbe = in_array($request->getHost(), ['127.0.0.1', 'localhost'], true);

        if (! $isLocalProbe && ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https://'))) {
            URL::forceScheme('https');
            $request->server->set('HTTPS', 'on');
        }

        Gate::define('manage', fn (User $user): bool => $user->role === 'admin');
        Gate::define('move-stock', fn (User $user): bool => in_array($user->role, ['admin', 'warehouse_staff'], true));
        Gate::define('reports', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));
    }
}
