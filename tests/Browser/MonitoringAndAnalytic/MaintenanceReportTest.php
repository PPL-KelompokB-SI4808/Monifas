<?php

use App\Enums\AssignmentStatus;
use App\Enums\FacilityCondition;
use App\Enums\RepairExecutionStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Repair;
use App\Models\RepairCost;
use App\Models\RepairMaterial;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

test('UAT-MTR-02-01: maintenance history and damage frequency ranking order most frequent asset first', function () {
    $management = User::factory()->withRole(UserRole::Management)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $techUser = User::factory()->withRole(UserRole::Technician)->create([
        'name' => 'Teknisi Uji',
        'is_active' => true,
    ]);
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $techUser->id, 'is_active' => true]);

    $location = Location::factory()->create(['is_active' => true]);
    $building = Building::factory()->create(['location_id' => $location->id, 'is_active' => true]);
    $category = FacilityCategory::factory()->create(['name' => 'HVAC', 'is_active' => true]);

    $frequentFacility = Facility::factory()->create([
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_category_id' => $category->id,
        'name' => 'AC Chiller Utama',
        'condition' => FacilityCondition::MinorDamage,
    ]);

    $rareFacility = Facility::factory()->create([
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_category_id' => $category->id,
        'name' => 'Pompa Air Cadangan',
        'condition' => FacilityCondition::Good,
    ]);

    // 2 repairs on frequentFacility, 1 repair on rareFacility
    foreach ([$frequentFacility, $frequentFacility, $rareFacility] as $index => $facility) {
        $report = Report::factory()->create([
            'location_id' => $location->id,
            'building_id' => $building->id,
            'facility_id' => $facility->id,
        ]);
        $assignment = Assignment::factory()->create([
            'report_id' => $report->id,
            'officer_id' => $officer->id,
            'assigned_by' => $management->id,
            'status' => AssignmentStatus::Completed,
        ]);
        Repair::create([
            'assignment_id' => $assignment->id,
            'report_id' => $report->id,
            'facility_id' => $facility->id,
            'officer_id' => $officer->id,
            'started_at' => now()->subDays($index + 1)->subHours(2),
            'ended_at' => now()->subDays($index + 1),
            'technical_action' => 'Perbaikan unit #'.($index + 1),
            'repair_result' => 'Normal kembali',
            'resulting_facility_condition' => FacilityCondition::Good,
            'status' => RepairExecutionStatus::Completed,
        ]);
    }

    $this->browse(function (Browser $browser) use ($management) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $management->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/monitoring-and-analytic/maintenance-report')
            ->waitFor('@mr-history-table')
            ->assertSeeIn('@mr-summary-total-repairs', '3')
            ->assertSeeIn('@mr-history-table', 'AC Chiller Utama')
            ->assertSeeIn('@mr-history-table', 'Pompa Air Cadangan')
            ->assertSeeIn('@mr-frequency-by-facility', '2x')
            ->assertSeeIn('@mr-frequency-by-facility', '1x');

        // Verify AC Chiller Utama appears before Pompa Air Cadangan in frequency ranking
        $orderedCorrectly = $browser->script("
            const text = document.querySelector('[dusk=\"mr-frequency-by-facility\"]')?.innerText || '';
            const idxFrequent = text.indexOf('AC Chiller Utama');
            const idxRare = text.indexOf('Pompa Air Cadangan');
            return idxFrequent !== -1 && idxRare !== -1 && idxFrequent < idxRare;
        ");
        expect($orderedCorrectly[0] ?? false)->toBeTrue();
    });
});

test('UAT-MTR-02-02: cost and material breakdown matches repair_materials and repair_costs tables', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('AdminPass123!'),
        'is_active' => true,
    ]);

    $techUser = User::factory()->withRole(UserRole::Technician)->create(['is_active' => true]);
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $techUser->id, 'is_active' => true]);

    $facility = Facility::factory()->create();
    $report = Report::factory()->create(['facility_id' => $facility->id]);
    $assignment = Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $admin->id,
        'status' => AssignmentStatus::Completed,
    ]);

    $repair = Repair::create([
        'assignment_id' => $assignment->id,
        'report_id' => $report->id,
        'facility_id' => $facility->id,
        'officer_id' => $officer->id,
        'started_at' => now()->subHours(3),
        'ended_at' => now(),
        'technical_action' => 'Penggantian kompresor & freon',
        'repair_result' => 'Berhasil',
        'resulting_facility_condition' => FacilityCondition::Good,
        'status' => RepairExecutionStatus::Completed,
    ]);

    RepairMaterial::create([
        'repair_id' => $repair->id,
        'material_name' => 'Kompresor Inverter 2PK',
        'material_type' => 'Suku Cadang',
        'unit' => 'unit',
        'quantity' => 1,
        'unit_price' => 500000,
        'subtotal' => 500000,
    ]);

    RepairMaterial::create([
        'repair_id' => $repair->id,
        'material_name' => 'Freon R32',
        'material_type' => 'Habis Pakai',
        'unit' => 'tabung',
        'quantity' => 2,
        'unit_price' => 125000,
        'subtotal' => 250000,
    ]);

    RepairCost::create([
        'repair_id' => $repair->id,
        'material_cost' => 750000,
        'vendor_service_cost' => 150000,
        'operational_cost' => 0,
        'total_cost' => 900000,
        'recorded_by' => $admin->id,
    ]);

    $this->assertDatabaseHas('repair_materials', [
        'repair_id' => $repair->id,
        'material_name' => 'Kompresor Inverter 2PK',
        'subtotal' => 500000,
    ]);
    $this->assertDatabaseHas('repair_costs', [
        'repair_id' => $repair->id,
        'material_cost' => 750000,
        'total_cost' => 900000,
    ]);

    $this->browse(function (Browser $browser) use ($admin) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/monitoring-and-analytic/maintenance-report')
            ->waitFor('@mr-top-materials-table')
            ->assertSeeIn('@mr-summary-total-cost', 'Rp 750.000')
            ->assertSeeIn('@mr-top-materials-table', 'Kompresor Inverter 2PK')
            ->assertSeeIn('@mr-top-materials-table', 'Rp 500.000')
            ->assertSeeIn('@mr-top-materials-table', 'Freon R32')
            ->assertSeeIn('@mr-top-materials-table', 'Rp 250.000');
    });
});

test('UAT-MTR-02-03: duration metrics, technician info, and preventive vs reactive ratio render accurately', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $techUser = User::factory()->withRole(UserRole::Technician)->create([
        'name' => 'Teknisi Preventif',
        'is_active' => true,
    ]);
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $techUser->id, 'is_active' => true]);

    $facility = Facility::factory()->create();
    $report = Report::factory()->create(['facility_id' => $facility->id]);

    $assignmentReactive = Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => AssignmentStatus::Completed,
    ]);

    // Reactive repair: 2 hours duration
    Repair::create([
        'assignment_id' => $assignmentReactive->id,
        'report_id' => $report->id,
        'facility_id' => $facility->id,
        'officer_id' => $officer->id,
        'started_at' => now()->subHours(2),
        'ended_at' => now(),
        'technical_action' => 'Perbaikan reaktif darurat',
        'repair_result' => 'Selesai',
        'resulting_facility_condition' => FacilityCondition::Good,
        'status' => RepairExecutionStatus::Completed,
    ]);

    $assignmentPreventive = Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => AssignmentStatus::Completed,
    ]);

    // Preventive repair (report_id = null): 4 hours duration -> avg = 3.0 jam
    Repair::create([
        'assignment_id' => $assignmentPreventive->id,
        'report_id' => null,
        'facility_id' => $facility->id,
        'officer_id' => $officer->id,
        'started_at' => now()->subHours(4),
        'ended_at' => now(),
        'technical_action' => 'Inspeksi rutin preventif',
        'repair_result' => 'Baik',
        'resulting_facility_condition' => FacilityCondition::Good,
        'status' => RepairExecutionStatus::Completed,
    ]);

    $this->browse(function (Browser $browser) use ($supervisor) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $supervisor->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/monitoring-and-analytic/maintenance-report')
            ->waitFor('@mr-preventive-reactive-canvas')
            ->assertSeeIn('@mr-summary-completed-repairs', '2')
            ->assertSeeIn('@mr-summary-avg-duration', '3.0 jam')
            ->assertSeeIn('@mr-preventive-count', '1')
            ->assertSeeIn('@mr-preventive-count', '50.0%')
            ->assertSeeIn('@mr-reactive-count', '1')
            ->assertSeeIn('@mr-reactive-count', '50.0%')
            ->assertSeeIn('@mr-history-table', 'Teknisi Preventif')
            ->assertSeeIn('@mr-history-table', 'Preventive')
            ->assertSeeIn('@mr-history-table', 'Reaktif');
    });
});

test('UAT-MTR-02-04: PDF/CSV exports work with active filters, empty period shows empty notice, and RBAC denies reporter', function () {
    $management = User::factory()->withRole(UserRole::Management)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $techUser = User::factory()->withRole(UserRole::Technician)->create(['is_active' => true]);
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $techUser->id, 'is_active' => true]);
    $facility = Facility::factory()->create(['name' => 'Panel Listrik Ekspor']);
    $report = Report::factory()->create(['facility_id' => $facility->id]);
    $assignment = Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $management->id,
        'status' => AssignmentStatus::Completed,
    ]);

    Repair::create([
        'assignment_id' => $assignment->id,
        'report_id' => $report->id,
        'facility_id' => $facility->id,
        'officer_id' => $officer->id,
        'started_at' => now()->subHour(),
        'ended_at' => now(),
        'technical_action' => 'Pengecekan MCB',
        'repair_result' => 'Aman',
        'resulting_facility_condition' => FacilityCondition::Good,
        'status' => RepairExecutionStatus::Completed,
    ]);

    $this->browse(function (Browser $browser) use ($management, $reporter) {
        // 1. Reporter RBAC check
        $browser->logout()
            ->visit('/login')
            ->type('#email', $reporter->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/reporting/reports')
            ->visit('/dashboard/monitoring-and-analytic/maintenance-report')
            ->assertSee('403')
            ->visit('/dashboard/monitoring-and-analytic/maintenance-report/export?export=print')
            ->assertSee('403');

        // 2. Management exports with active filter
        $browser->logout()
            ->visit('/login')
            ->type('#email', $management->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/monitoring-and-analytic/maintenance-report')
            ->select('#mr-period', 'month')
            ->click('@mr-filter-submit')
            ->waitUntil('new URLSearchParams(window.location.search).get("period") === "month"')
            ->click('@mr-export-trigger')
            ->waitFor('@mr-export-modal')
            ->assertPresent('@mr-export-csv-link')
            ->assertPresent('@mr-export-print-link');

        // Verify CSV export endpoint returns HTTP 200 & text/csv without 500
        $csvStatus = $browser->script("
            return fetch('/dashboard/monitoring-and-analytic/maintenance-report/export?period=month&export=csv')
                .then(r => ({ status: r.status, type: r.headers.get('content-type') }));
        ");
        expect($csvStatus[0]['status'] ?? null)->toBe(200);
        expect($csvStatus[0]['type'] ?? '')->toContain('text/csv');

        // Verify Print / PDF export view renders cleanly with filtered record
        $browser->visit('/dashboard/monitoring-and-analytic/maintenance-report/export?period=month&export=print')
            ->assertSee('Laporan & Analisis Pemeliharaan')
            ->assertSee('Panel Listrik Ekspor')
            ->assertSee('Cetak / Simpan PDF');

        // 3. Empty period shows empty state on both index and print export
        $browser->visit('/dashboard/monitoring-and-analytic/maintenance-report?start_date=2020-01-01&end_date=2020-01-31')
            ->waitFor('@mr-history-empty')
            ->assertSee('Belum ada riwayat pemeliharaan')
            ->visit('/dashboard/monitoring-and-analytic/maintenance-report/export?start_date=2020-01-01&end_date=2020-01-31&export=print')
            ->assertSee('Tidak ada data pemeliharaan.');
    });
});
