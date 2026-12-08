<?php

namespace App\Providers;

use App\Models\ResearchGroup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(8)->by(Str::transliterate(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            ));
        });

        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();
            if (! $user) {
                return;
            }

            $memberships = $user->memberships()->with('group')->get();
            $activeGroup = null;
            $activeGroupRole = null;

            if ($user->active_group_id) {
                $matched = $memberships->firstWhere('group_id', $user->active_group_id);
                if ($matched && $matched->group) {
                    $activeGroup = $matched->group;
                    $activeGroupRole = $matched->role;
                } elseif ($user->is_system_admin) {
                    $activeGroup = ResearchGroup::find($user->active_group_id);
                }
            }

            if (! $activeGroup && $memberships->isNotEmpty()) {
                $preferred = $user->active_context === 'adviser'
                    ? ($memberships->firstWhere('role', 'adviser') ?? $memberships->first())
                    : ($memberships->first(fn ($m) => in_array($m->role, ['leader', 'member'], true)) ?? $memberships->first());

                if ($preferred && $preferred->group) {
                    $activeGroup = $preferred->group;
                    $activeGroupRole = $preferred->role;
                    $user->updateQuietly(['active_group_id' => $activeGroup->id]);
                }
            }

            $unreadNotificationsCount = $user->captainNotifications()->where('is_read', false)->count();

            $view->with([
                'shellMemberships' => $memberships,
                'shellActiveGroup' => $activeGroup,
                'shellActiveRole' => $activeGroupRole,
                'shellUnreadCount' => $unreadNotificationsCount,
            ]);
        });
    }
}
