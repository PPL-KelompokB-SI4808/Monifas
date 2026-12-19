@php
$currentUser = auth()->user();

$allModules = [
    [
        'name' => 'Monitoring',
        'slug' => 'monitoring-and-analytic',
        'icon' => 'lucide-chart-column',
        'submodules' => [
            [
                'title' => 'Dashboard',
                'slug' => 'dashboard',
                'permission' => \App\Enums\Permission::MonitoringDashboardView->value,
                'url' => route('monitoring-and-analytic.dashboard.index'),
                'is_active' => request()->is('dashboard') || request()->is('dashboard/monitoring-and-analytic/dashboard*'),
            ],
            [
                'title' => 'Maintenance Reports',
                'slug' => 'maintenance-report',
                'permission' => \App\Enums\Permission::MonitoringMaintenanceReportView->value,
                'url' => route('monitoring-and-analytic.maintenance-report.index'),
                'is_active' => request()->is('dashboard/monitoring-and-analytic/maintenance-report*'),
            ],
            [
                'title' => 'SLA Monitoring',
                'slug' => 'sla-monitoring',
                'permission' => \App\Enums\Permission::MonitoringSlaView->value,
                'url' => route('dashboard.submodule', ['module' => 'monitoring-and-analytic', 'submodule' => 'sla-monitoring']),
                'is_active' => request()->is('dashboard/monitoring-and-analytic/sla-monitoring*'),
            ],
        ],
    ],
    [
        'name' => 'Facility',
        'slug' => 'facility',
        'icon' => 'lucide-building-2',
        'submodules' => [
            [
                'title' => 'Buildings',
                'slug' => 'buildings',
                'permission' => \App\Enums\Permission::FacilityBuildingsView->value,
                'url' => route('facility.buildings.index'),
                'is_active' => request()->is('dashboard/buildings*'),
            ],
            [
                'title' => 'Rooms',
                'slug' => 'rooms',
                'permission' => \App\Enums\Permission::FacilityRoomsView->value,
                'url' => route('facility.rooms.index'),
                'is_active' => request()->is('dashboard/rooms*'),
            ],
            [
                'title' => 'Facilities',
                'slug' => 'facilities',
                'permission' => \App\Enums\Permission::FacilityFacilitiesView->value,
                'url' => route('facility.facilities.index'),
                'is_active' => request()->is('dashboard/facilities*'),
            ],
        ],
    ],
    [
        'name' => 'Location & Category',
        'slug' => 'location-and-category',
        'icon' => 'lucide-map-pin',
        'submodules' => [
            [
                'title' => 'Locations',
                'slug' => 'locations',
                'permission' => \App\Enums\Permission::LocationLocationsView->value,
                'url' => route('location-and-category.locations.index'),
                'is_active' => request()->is('dashboard/location-and-category/locations*'),
            ],
            [
                'title' => 'Area Zones',
                'slug' => 'area-zones',
                'permission' => \App\Enums\Permission::LocationLocationsView->value,
                'url' => route('location-and-category.area-zones.index'),
                'is_active' => request()->is('dashboard/location-and-category/area-zones*'),
            ],
            [
                'title' => 'Facility Categories',
                'slug' => 'facility-categories',
                'permission' => \App\Enums\Permission::LocationFacilityCategoriesView->value,
                'url' => route('location-and-category.facility-categories.index'),
                'is_active' => request()->is('dashboard/location-and-category/facility-categories*'),
            ],
            [
                'title' => 'Damage Categories',
                'slug' => 'damage-categories',
                'permission' => \App\Enums\Permission::LocationDamageCategoriesView->value,
                'url' => route('location-and-category.damage-categories.index'),
                'is_active' => request()->is('dashboard/location-and-category/damage-categories*'),
            ],
        ],
    ],
    [
        'name' => 'Reporting',
        'slug' => 'reporting',
        'icon' => 'lucide-file-text',
        'submodules' => [
            [
                'title' => 'Damage Reports',
                'slug' => 'reports',
                'permission' => \App\Enums\Permission::ReportingReportsView->value,
                'url' => route('reporting.reports.index'),
                'is_active' => request()->is('dashboard/reporting/reports*'),
            ],
            [
                'title' => 'Report Evidence',
                'slug' => 'report-evidence',
                'permission' => \App\Enums\Permission::ReportingReportEvidenceView->value,
                'url' => route('reporting.report-evidence.index'),
                'is_active' => request()->routeIs('reporting.report-evidence.*') || request()->is('dashboard/reporting/report-evidence*'),
            ],
            [
                'title' => 'Report Priorities',
                'slug' => 'report-priorities',
                'permission' => \App\Enums\Permission::ReportingPrioritiesView->value,
                'url' => route('reporting.report-priorities.index'),
                'is_active' => request()->is('dashboard/reporting/report-priorities*'),
            ],
        ],
    ],
    [
        'name' => 'Maintenance',
        'slug' => 'maintenance',
        'icon' => 'lucide-hard-hat',
        'submodules' => [
            [
                'title' => 'Officers',
                'slug' => 'officers',
                'permission' => \App\Enums\Permission::MaintenanceOfficersView->value,
                'url' => route('maintenance.officers.index'),
                'is_active' => request()->is('dashboard/maintenance/officers*'),
            ],
            [
                'title' => 'Assignments',
                'slug' => 'assignments',
                'permission' => \App\Enums\Permission::MaintenanceAssignmentsView->value,
                'url' => route('maintenance.assignments.index'),
                'is_active' => request()->is('dashboard/maintenance/assignments*'),
            ],
            [
                'title' => 'My Tasks',
                'slug' => 'my-tasks',
                'url' => route('maintenance.assignments.my-tasks.index'),
                'is_active' => request()->routeIs('maintenance.assignments.my-tasks.*'),
                'visible' => auth()->user()?->hasRole(\App\Enums\UserRole::Technician) ?? false,
            ],
            [
                'title' => 'Jadwal Saya',
                'slug' => 'my-schedules',
                'url' => route('maintenance.schedules.my-schedules.index'),
                'is_active' => request()->routeIs('maintenance.schedules.my-schedules.*'),
                'visible' => auth()->user()?->hasRole(\App\Enums\UserRole::Technician) ?? false,
            ],
            [
                'title' => 'Schedules',
                'slug' => 'schedules',
                'permission' => \App\Enums\Permission::MaintenanceSchedulesView->value,
                'url' => route('dashboard.submodule', ['module' => 'maintenance', 'submodule' => 'schedules']),
                'is_active' => request()->is('dashboard/maintenance/schedules*'),
            ],
        ],
    ],
    [
        'name' => 'Repair',
        'slug' => 'repair',
        'icon' => 'lucide-wrench',
        'submodules' => [
          [
                 'title' => 'Repairs',
                 'slug' => 'repairs',
                 'url' => route('repair.repairs.index'),
                 'is_active' => request()->is('repair/repairs*'),
             ],
         [
                   'title' => 'Materials',
                   'slug' => 'materials',
                   'url' => route('repair.repairs.index'),
                   'is_active' => request()->is('dashboard/repair/repairs/*/materials*'),
            ],
            [
                'title' => 'Costs',
                'slug' => 'costs',
                'permission' => \App\Enums\Permission::RepairCostsView->value,
                'url' => route('dashboard.submodule', ['module' => 'repair', 'submodule' => 'costs']),
                'is_active' => request()->is('dashboard/repair/costs*'),
            ],
        ],
    ],
    [
        'name' => 'Supporting',
        'slug' => 'supporting',
        'icon' => 'lucide-life-buoy',
        'submodules' => [
            [
                'title' => 'Announcements',
                'slug' => 'announcements',
                'permission' => \App\Enums\Permission::SupportingAnnouncementsView->value,
                'url' => route('supporting.announcements.index'),
                'is_active' => request()->is('dashboard/supporting/announcements*'),
            ],
            [
                'title' => 'Feedback',
                'slug' => 'feedback',
                'permission' => \App\Enums\Permission::SupportingFeedbackView->value,
                'url' => route('supporting.feedback.index'),
                'is_active' => request()->is('dashboard/supporting/feedback*'),
            ],
            [
                'title' => 'Campaigns',
                'slug' => 'campaigns',
                'permission' => \App\Enums\Permission::SupportingCampaignsView->value,
                'url' => route('supporting.campaigns.index'),
                'is_active' => request()->is('dashboard/supporting/campaigns*'),
            ],
        ],
    ],
    [
        'name' => 'Users & Access',
        'slug' => 'users-and-access',
        'icon' => 'lucide-users',
        'submodules' => [
            [
                'title' => 'Users',
                'slug' => 'users',
                'permission' => \App\Enums\Permission::UsersAndAccessUsersManage->value,
                'url' => route('users-and-access.users.index'),
                'is_active' => request()->is('dashboard/users-and-access/users') || request()->is('dashboard/users-and-access/users/*') && ! request()->is('dashboard/users-and-access/users/notifications*'),
            ],
            [
                'title' => 'Roles',
                'slug' => 'roles',
                'permission' => \App\Enums\Permission::UsersAndAccessRolesManage->value,
                'url' => route('users-and-access.roles.index'),
                'is_active' => request()->is('dashboard/users-and-access/roles*'),
            ],
            [
                'title' => 'User Addresses',
                'slug' => 'user-addresses',
                'permission' => \App\Enums\Permission::UsersAndAccessAddressesManage->value,
                'url' => route('users-and-access.user-addresses.index'),
                'is_active' => request()->is('dashboard/users-and-access/user-addresses*'),
            ],
            [
                'title' => 'Notifications',
                'slug' => 'notifications',
                'permission' => null,
                'url' => route('users-and-access.notifications.index'),
                'is_active' => request()->is('dashboard/users-and-access/notifications*') || request()->is('dashboard/users-and-access/users/notifications*'),
            ],
        ],
    ],
];

$modules = collect($allModules)
    ->map(function (array $module) use ($currentUser): array {
        $module['submodules'] = array_values(array_filter(
            $module['submodules'],
            static function (array $submodule) use ($currentUser): bool {
                if (! $currentUser || ! $currentUser->is_active) {
                    return false;
                }

                if (array_key_exists('visible', $submodule) && ! $submodule['visible']) {
                    return false;
                }

                $permission = $submodule['permission'] ?? null;

                if ($permission === null) {
                    return true;
                }

                return $currentUser->can($permission);
            }
        ));

        return $module;
    })
    ->filter(static fn (array $module): bool => ! empty($module['submodules']))
    ->values()
    ->all();
@endphp

<aside
    class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-border bg-background transition-transform duration-200 ease-in-out md:static md:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
>
    {{-- Brand --}}
    <div class="flex h-14 items-center justify-between border-b border-border px-4">
        <a href="{{ route('dashboard') }}"
           class="flex items-center gap-2.5 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            {{-- Icon mark --}}
            <img src="{{ asset('images/monifas-icon-only.svg') }}"
                 alt="MONIFAS"
                 class="h-7 w-7 shrink-0" />
            {{-- Wordmark (text only, since icon is separate) --}}
            <div class="flex flex-col leading-none">
                <span class="font-display text-sm font-bold text-foreground" style="letter-spacing: -0.03em;">MONIFAS</span>
                <span class="mt-0.5 text-[10px] text-muted-foreground">Facility Monitoring</span>
            </div>
        </a>

        {{-- Mobile close --}}
        <button
            type="button"
            class="rounded-md p-1.5 text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground md:hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            @click="sidebarOpen = false"
            aria-label="Tutup sidebar"
        >
            <x-lucide-x class="h-4 w-4" />
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-3" aria-label="Navigasi Dashboard">
        <div class="space-y-0.5">
            @foreach ($modules as $module)
                @php
                    $isModuleActive = collect($module['submodules'])->contains('is_active', true);
                @endphp
                <div x-data="{ open: {{ $isModuleActive ? 'true' : 'false' }} }">
                    {{-- Module trigger --}}
                    <button
                        type="button"
                        dusk="sidebar-module-{{ $module['slug'] }}"
                        @click="open = !open"
                        class="group flex w-full items-center justify-between rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring
                            {{ $isModuleActive
                                ? 'bg-secondary text-foreground'
                                : 'text-muted-foreground hover:bg-secondary/70 hover:text-foreground' }}"
                    >
                        <span class="flex items-center gap-2">
                            <x-dynamic-component
                                :component="$module['icon']"
                                class="h-3.5 w-3.5 shrink-0 {{ $isModuleActive ? 'text-foreground' : 'text-muted-foreground group-hover:text-foreground' }}"
                            />
                            {{ $module['name'] }}
                        </span>
                        <x-lucide-chevron-right
                            class="h-3 w-3 text-muted-foreground/60 transition-transform duration-150"
                            ::class="open ? 'rotate-90' : ''"
                        />
                    </button>

                    {{-- Submodules --}}
                    <div
                        x-show="open"
                        x-cloak
                        class="ml-3 mt-0.5 space-y-0.5 border-l border-border pl-3 pb-1"
                    >
                        @foreach ($module['submodules'] as $sub)
                            @if ($sub['visible'] ?? true)
                                <a
                                    href="{{ $sub['url'] }}"
                                    dusk="sidebar-link-{{ $module['slug'] }}-{{ $sub['slug'] }}"
                                    class="flex items-center rounded-md px-2 py-1 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring
                                        {{ $sub['is_active']
                                            ? 'bg-primary/10 text-primary font-semibold'
                                            : 'text-muted-foreground hover:bg-secondary/60 hover:text-foreground' }}"
                                >
                                    {{ $sub['title'] }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </nav>

    {{-- Footer --}}
    <div class="border-t border-border p-3">
        <a
            href="/"
            class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
            <x-lucide-arrow-left class="h-3.5 w-3.5" />
            Kembali ke Beranda
        </a>
    </div>
</aside>
