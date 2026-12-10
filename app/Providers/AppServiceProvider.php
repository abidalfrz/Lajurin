<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('manage', fn (User $user): bool => $user->role === 'admin');
        Gate::define('move-stock', fn (User $user): bool => in_array($user->role, ['admin', 'warehouse_staff'], true));
        Gate::define('reports', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));
    }
}
