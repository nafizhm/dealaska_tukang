<?php

namespace App\Providers;

use App\Http\Middleware\RecordActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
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
        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen("eloquent.{$event}: *", function (string $name, array $payload) use ($event): void {
                $audit = request()->attributes->get(RecordActivity::class);
                if ($audit && $payload[0] instanceof Model) {
                    $audit->change($event, $payload[0]);
                }
            });
        }

        Gate::define('manage-users', fn (User $user): bool => $user->role === 'admin');
        Gate::define('access-admin', fn (User $user): bool => in_array($user->role, ['admin', 'user'], true));
        Gate::define('access-mandor', fn (User $user): bool => $user->role === 'mandor');
        Gate::define('approve-kasbon', fn (User $user): bool => $user->role === 'admin');
        Gate::define('view-progress', fn (User $user): bool => in_array($user->role, ['admin', 'user'], true));
        Gate::define('update-progress', fn (User $user): bool => $user->role === 'admin');
    }
}
