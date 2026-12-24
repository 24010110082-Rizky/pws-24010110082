<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Hanya admin yang boleh menambah, mengubah, dan menghapus province
        Gate::define('manage-provinces', fn (User $user) => $user->isAdmin());

        // Admin dan operator boleh menulis city dan district
        Gate::define('manage-regions', fn (User $user) => $user->isAdmin() || $user->isOperator());

        // Hanya admin yang boleh memulihkan data terhapus
        Gate::define('restore-regions', fn (User $user) => $user->isAdmin());
    }
}