<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Building;
use App\Models\DamageCategory;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Feedback;
use App\Models\Location;
use App\Models\MaintenanceCampaign;
use App\Models\MaintenanceOfficer;
use App\Models\Notification;
use App\Models\Repair;
use App\Models\RepairMaterial;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Models\UserAddress;
use App\Policies\AnnouncementPolicy;
use App\Policies\AssignmentPolicy;
use App\Policies\BuildingPolicy;
use App\Policies\DamageCategoryPolicy;
use App\Policies\FacilityCategoryPolicy;
use App\Policies\FacilityPolicy;
use App\Policies\FeedbackPolicy;
use App\Policies\LocationPolicy;
use App\Policies\MaintenanceCampaignPolicy;
use App\Policies\MaintenanceOfficerPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\RepairMaterialPolicy;
use App\Policies\RepairPolicy;
use App\Policies\ReportPolicy;
use App\Policies\ReportPriorityPolicy;
use App\Policies\RolePolicy;
use App\Policies\RoomPolicy;
use App\Policies\UserAddressPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Blade;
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
        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->hasRole(UserRole::Admin));
        Gate::define('manage-roles', fn (User $user): bool => $user->is_active && $user->hasRole(UserRole::Admin));

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }

        Gate::policy(Building::class, BuildingPolicy::class);
        Gate::policy(Room::class, RoomPolicy::class);
        Gate::policy(Facility::class, FacilityPolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(FacilityCategory::class, FacilityCategoryPolicy::class);
        Gate::policy(DamageCategory::class, DamageCategoryPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
        Gate::policy(ReportPriority::class, ReportPriorityPolicy::class);
        Gate::policy(MaintenanceOfficer::class, MaintenanceOfficerPolicy::class);
        Gate::policy(Assignment::class, AssignmentPolicy::class);
        Gate::policy(Repair::class, RepairPolicy::class);
        Gate::policy(RepairMaterial::class, RepairMaterialPolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(MaintenanceCampaign::class, MaintenanceCampaignPolicy::class);
        Gate::policy(Feedback::class, FeedbackPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(UserAddress::class, UserAddressPolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);

        Blade::anonymousComponentPath(resource_path('views/pages/home/components'), 'home');

        $modules = [
            'users-and-access' => ['users', 'roles', 'user-addresses'],
            'facility' => ['buildings', 'rooms', 'facilities'],
            'location-and-category' => ['locations', 'area-zones', 'facility-categories', 'damage-categories'],
            'reporting' => ['reports', 'report-evidence', 'report-priorities'],
            'maintenance' => ['officers', 'assignments', 'schedules'],
            'repair' => ['repairs', 'materials', 'costs'],
            'monitoring-and-analytic' => ['dashboard', 'maintenance-report', 'sla-monitoring'],
            'supporting' => ['announcements', 'feedback', 'campaigns'],
        ];

        // Pendaftaran dinamis komponen submodul sesuai standar namespace <modul>-<submodul>
        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/users-and-access/users/components'),
            'users-and-access-users'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/users-and-access/roles/components'),
            'users-and-access-roles'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/users-and-access/user-addresses/components'),
            'users-and-access-user-addresses'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/supporting/announcements/components'),
            'supporting-announcements'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/supporting/campaigns/components'),
            'supporting-campaigns'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/facility/buildings/components'),
            'facility-buildings'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/location-and-category/locations/components'),
            'location-and-category-locations'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/location-and-category/facility-categories/components'),
            'location-and-category-facility-categories'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/location-and-category/damage-categories/components'),
            'location-and-category-damage-categories'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/reporting/report-priorities/components'),
            'reporting-report-priorities'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/reporting/reports/components'),
            'reporting-reports'
        );

        Blade::anonymousComponentPath(
            resource_path('views/pages/dashboard/reporting/report-evidence/components'),
            'reporting-report-evidence'
        );

        foreach ($modules as $module => $submodules) {
            foreach ($submodules as $submodule) {
                $componentsPath = resource_path("views/pages/dashboard/{$module}/{$submodule}/components");

                // Mendaftarkan namespace dengan format kebab-case: <modul>-<submodul> dan short name <submodul>
                Blade::anonymousComponentPath($componentsPath, "{$module}-{$submodule}");
                Blade::anonymousComponentPath($componentsPath, $submodule);
            }
        }
    }
}
