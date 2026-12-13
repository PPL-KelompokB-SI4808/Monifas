<?php

use App\Enums\AssignmentStatus;
use App\Enums\FacilityCondition;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

test('UAT-MTR-01-01: management KPI summary cards match seeded database counts', function () {
    $management = User::factory()->withRole(UserRole::Management)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create(['is_active' => true]);
    $techUser = User::factory()->withRole(UserRole::Technician)->create(['is_active' => true]);
    $officer = MaintenanceOfficer::factory()->create([
        'user_id' => $techUser->id,
        'is_active' => true,
    ]);

    $location = Location::factory()->create(['is_active' => true]);
    $building = Building::factory()->create(['location_id' => $location->id, 'is_active' => true]);

    // 2 problematic assets, 1 good asset
    $brokenFacility1 = Facility::factory()->create([
        'location_id' => $location->id,
        'building_id' => $building->id,
        'condition' => FacilityCondition::MinorDamage,
    ]);
    $brokenFacility2 = Facility::factory()->create([
        'location_id' => $location->id,
        'building_id' => $building->id,
        'condition' => FacilityCondition::MajorDamage,
    ]);
    $goodFacility = Facility::factory()->create([
        'location_id' => $location->id,
        'building_id' => $building->id,
        'condition' => FacilityCondition::Good,
    ]);

    // 3 active reports (Submitted, Verified, InProgress), 2 completed reports, 1 rejected
    $activeReport1 = Report::factory()->create([
        'reporter_id' => $reporter->id,
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_id' => $brokenFacility1->id,
        'status' => ReportStatus::Pending,
    ]);
    $activeReport2 = Report::factory()->create([
        'reporter_id' => $reporter->id,
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_id' => $brokenFacility2->id,
        'status' => ReportStatus::InProgress,
    ]);
    Report::factory()->create([
        'reporter_id' => $reporter->id,
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_id' => $brokenFacility1->id,
        'status' => ReportStatus::Verified,
    ]);
    Report::factory()->count(2)->create([
        'reporter_id' => $reporter->id,
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_id' => $goodFacility->id,
        'status' => ReportStatus::Completed,
    ]);
    Report::factory()->create([
        'reporter_id' => $reporter->id,
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_id' => $goodFacility->id,
        'status' => ReportStatus::Rejected,
    ]);

    // 2 active maintenance assignments (Assigned, InProgress) + 1 Completed
    Assignment::factory()->create([
        'report_id' => $activeReport1->id,
        'officer_id' => $officer->id,
        'assigned_by' => $management->id,
        'status' => AssignmentStatus::Assigned,
    ]);
    Assignment::factory()->create([
        'report_id' => $activeReport2->id,
        'officer_id' => $officer->id,
        'assigned_by' => $management->id,
        'status' => AssignmentStatus::InProgress,
    ]);
    Assignment::factory()->create([
        'report_id' => $activeReport1->id,
        'officer_id' => $officer->id,
        'assigned_by' => $management->id,
        'status' => AssignmentStatus::Completed,
        'completed_at' => now(),
    ]);

    $this->browse(function (Browser $browser) use ($management) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $management->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->waitFor('@kpi-value-active-reports')
            ->assertSeeIn('@kpi-value-active-reports', '3')
            ->assertSeeIn('@kpi-value-completed-reports', '2')
            ->assertSeeIn('@kpi-value-problematic-assets', '2')
            ->assertSeeIn('@kpi-value-maintenance-tasks', '2');
    });
});

test('UAT-MTR-01-02: Chart.js trend canvas renders cleanly and team performance widget is visible for management and supervisor', function () {
    $management = User::factory()->withRole(UserRole::Management)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $techUser = User::factory()->withRole(UserRole::Technician)->create([
        'name' => 'Teknisi Andalan',
        'is_active' => true,
    ]);
    $officer = MaintenanceOfficer::factory()->create([
        'user_id' => $techUser->id,
        'employee_code' => 'TECH-007',
        'is_active' => true,
    ]);

    $report = Report::factory()->create(['status' => ReportStatus::Completed]);
    Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $management->id,
        'status' => AssignmentStatus::Completed,
        'started_at' => now()->subHours(2),
        'completed_at' => now(),
    ]);

    $this->browse(function (Browser $browser) use ($management, $supervisor) {
        foreach ([$management, $supervisor] as $viewer) {
            $browser->logout()
                ->visit('/login')
                ->type('#email', $viewer->email)
                ->type('#password', 'Password123!')
                ->click('@login-submit')
                ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
                ->waitFor('@operational-trend-canvas')
                ->waitFor('@team-performance-widget')
                ->assertPresent('@team-performance-table')
                ->assertSee('Teknisi Andalan')
                ->assertSee('TECH-007');

            $canvasReady = $browser->script("
                const c = document.querySelector('[dusk=\"operational-trend-canvas\"]');
                return c !== null && c.width > 0 && c.height > 0;
            ");
            expect($canvasReady[0] ?? false)->toBeTrue();

            $severeLogs = collect($browser->driver->manage()->getLog('browser'))
                ->where('level', 'SEVERE')
                ->values()
                ->all();
            expect($severeLogs)->toBeEmpty();

            $browser->click('@user-menu-trigger')
                ->waitFor('@logout-button')
                ->click('@logout-button')
                ->waitForLocation('/')
                ->assertGuest();
        }
    });
});

test('UAT-MTR-01-03: single, combined, empty-range, and invalid-date filters behave accurately', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create(['is_active' => true]);

    $techUserA = User::factory()->withRole(UserRole::Technician)->create(['name' => 'Teknisi Alpha', 'is_active' => true]);
    $officerA = MaintenanceOfficer::factory()->create(['user_id' => $techUserA->id, 'employee_code' => 'TECH-A', 'is_active' => true]);

    $techUserB = User::factory()->withRole(UserRole::Technician)->create(['name' => 'Teknisi Beta', 'is_active' => true]);
    $officerB = MaintenanceOfficer::factory()->create(['user_id' => $techUserB->id, 'employee_code' => 'TECH-B', 'is_active' => true]);

    $locA = Location::factory()->create(['name' => 'Kawasan Utara', 'is_active' => true]);
    $bldA = Building::factory()->create(['location_id' => $locA->id, 'name' => 'Gedung Utara 1', 'is_active' => true]);
    $facA = Facility::factory()->create([
        'location_id' => $locA->id,
        'building_id' => $bldA->id,
        'name' => 'AC Sentral Utara',
        'condition' => FacilityCondition::MinorDamage,
    ]);

    $locB = Location::factory()->create(['name' => 'Kawasan Selatan', 'is_active' => true]);
    $bldB = Building::factory()->create(['location_id' => $locB->id, 'name' => 'Gedung Selatan 1', 'is_active' => true]);
    $facB = Facility::factory()->create([
        'location_id' => $locB->id,
        'building_id' => $bldB->id,
        'name' => 'Lift Selatan',
        'condition' => FacilityCondition::Good,
    ]);

    $reportA = Report::factory()->create([
        'reporter_id' => $reporter->id,
        'location_id' => $locA->id,
        'building_id' => $bldA->id,
        'facility_id' => $facA->id,
        'status' => ReportStatus::InProgress,
    ]);
    Assignment::factory()->create([
        'report_id' => $reportA->id,
        'officer_id' => $officerA->id,
        'assigned_by' => $admin->id,
        'status' => AssignmentStatus::InProgress,
    ]);

    $reportB = Report::factory()->create([
        'reporter_id' => $reporter->id,
        'location_id' => $locB->id,
        'building_id' => $bldB->id,
        'facility_id' => $facB->id,
        'status' => ReportStatus::Completed,
    ]);
    Assignment::factory()->create([
        'report_id' => $reportB->id,
        'officer_id' => $officerB->id,
        'assigned_by' => $admin->id,
        'status' => AssignmentStatus::Completed,
        'completed_at' => now(),
    ]);

    $this->browse(function (Browser $browser) use ($admin, $locA, $bldA, $facA, $officerA) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard');

        // 1. Single filter: location_id = Kawasan Utara
        $browser->select('#filter-location', (string) $locA->id)
            ->click('@dashboard-filter-submit')
            ->waitUntil('new URLSearchParams(window.location.search).get("location_id") === "'.$locA->id.'"')
            ->assertSeeIn('@kpi-value-active-reports', '1')
            ->assertSeeIn('@kpi-value-completed-reports', '0')
            ->assertSeeIn('@kpi-value-problematic-assets', '1')
            ->assertSeeIn('@team-performance-table', 'Teknisi Alpha')
            ->assertDontSeeIn('@team-performance-table', 'Teknisi Beta');

        // 2. Combined filter: location + building + facility + status + officer
        $browser->select('#filter-building', (string) $bldA->id)
            ->select('#filter-facility', (string) $facA->id)
            ->select('#filter-status', ReportStatus::InProgress->value)
            ->select('#filter-officer', (string) $officerA->id)
            ->click('@dashboard-filter-submit')
            ->waitUntil('new URLSearchParams(window.location.search).get("officer_id") === "'.$officerA->id.'"')
            ->assertSeeIn('@kpi-value-active-reports', '1')
            ->assertSeeIn('@kpi-value-maintenance-tasks', '1')
            ->assertSee('Teknisi Alpha');

        // 3. Empty date range (no transactions) -> empty state message
        $browser->click('@dashboard-filter-reset')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard');

        $browser->script([
            "document.querySelector('#filter-start-date').value = '2020-01-01';",
            "document.querySelector('#filter-end-date').value = '2020-01-31';",
        ]);

        $browser->click('@dashboard-filter-submit')
            ->waitUntil('new URLSearchParams(window.location.search).get("start_date") === "2020-01-01"')
            ->assertSeeIn('@kpi-value-active-reports', '0')
            ->assertSeeIn('@kpi-value-completed-reports', '0')
            ->assertSeeIn('@kpi-value-maintenance-tasks', '0')
            ->waitFor('@team-performance-empty')
            ->assertSee('Belum ada data penugasan teknisi');

        // 4. Negative path: end_date before start_date
        $browser->script([
            "document.querySelector('#filter-start-date').value = '2026-05-10';",
            "document.querySelector('#filter-end-date').value = '2026-05-01';",
        ]);

        $browser->click('@dashboard-filter-submit')
            ->waitForText('Tanggal akhir harus sama dengan atau setelah tanggal mulai.');
    });
});

test('UAT-MTR-01-04: RBAC denies reporter access and management dashboard loads within 3 seconds', function () {
    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $management = User::factory()->withRole(UserRole::Management)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $this->browse(function (Browser $browser) use ($reporter, $management) {
        // 1. Reporter RBAC check
        $browser->logout()
            ->visit('/login')
            ->type('#email', $reporter->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/reporting/reports')
            ->assertMissing('@sidebar-module-monitoring-and-analytic')
            ->visit('/dashboard/monitoring-and-analytic/dashboard')
            ->assertSee('403');

        // Logout reporter
        $browser->logout()
            ->visit('/login')
            ->type('#email', $management->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard');

        // 2. Measure dashboard load time <= 3.0 seconds (NF-PER-01)
        $start = microtime(true);
        $browser->visit('/dashboard/monitoring-and-analytic/dashboard')
            ->waitFor('@operational-trend-canvas')
            ->waitFor('@team-performance-widget');
        $elapsedSeconds = microtime(true) - $start;

        expect($elapsedSeconds)->toBeLessThanOrEqual(3.0);
    });
});
