<?php

namespace App\Providers;

use App\Models\Activity;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\AttendancePolicy;
use App\Policies\MemberPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Pagination\Paginator;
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
        Paginator::useBootstrapFive();

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Member::class, MemberPolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Attendance::class, AttendancePolicy::class);
        Gate::policy(AppNotification::class, NotificationPolicy::class);

        Gate::define('manage-pengurus', fn (User $user) => $user->isAdminUtama());
        Gate::define('manage-point-rules', fn (User $user) => $user->isAdminUtama());
        Gate::define('adjust-points', fn (User $user) => $user->isAdminUtama());
        Gate::define('manage-periods', fn (User $user) => $user->isAdminUtama());
        Gate::define('manage-badges', fn (User $user) => $user->isAdminUtama());
        Gate::define('manage-categories', fn (User $user) => $user->isAdminUtama());
        Gate::define('export-reports', fn (User $user) => $user->isAdminUtama());
        Gate::define('view-audit-logs', fn (User $user) => $user->isAdminUtama());
        Gate::define('manage-settings', fn (User $user) => $user->isAdminUtama());
    }
}
