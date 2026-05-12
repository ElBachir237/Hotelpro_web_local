<?php

namespace App\Providers;

use App\Events\RoomReleased;
use App\Listeners\CreateCleaningTaskOnRoomReleased;
use App\Modules\Housekeeping\Events\CleaningCompleted;
use App\Modules\Laundry\Listeners\CreateLaundryCollectionOnCleaningCompleted;
use Illuminate\Support\Facades\Event;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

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
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('super-admin')) {
                return true;
            }
        });

        Event::listen(RoomReleased::class, CreateCleaningTaskOnRoomReleased::class);
        Event::listen(CleaningCompleted::class, CreateLaundryCollectionOnCleaningCompleted::class);

        RateLimiter::for('notifications-poll', function ($request) {
            $key = 'notifications-poll:' . ($request->user()?->id ?? $request->ip());

            return Limit::perMinutes(1, 4)->by($key)->response(function () {
                return response()->json([
                    'message' => 'Too Many Requests',
                ], 429);
            });
        });

        RateLimiter::for('notifications', function ($request) {
            $key = 'notifications:' . ($request->user()?->id ?? $request->ip());

            return Limit::perMinutes(1, 4)->by($key)->response(function () {
                return response()->json([
                    'message' => 'Too Many Requests',
                ], 429);
            });
        });
    }
}


