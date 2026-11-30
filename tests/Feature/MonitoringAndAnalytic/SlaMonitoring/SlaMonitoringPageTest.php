<?php

use App\Enums\AssignmentStatus;
use App\Enums\SlaComplianceStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

afterEach(function (): void {
    $this->travelBack();
});

it('renders the SLA monitoring page for authorized roles', function (UserRole $roleSlug): void {
    $role = Role::factory()->create([
        'slug' => $roleSlug->value,
        'name' => $roleSlug->label(),
    ]);
    $user = User::factory()->create(['role_id' => $role->id]);

    $response = $this->withoutVite()
        ->actingAs($user)
        ->get(route('monitoring-and-analytic.sla-monitoring.index'));

    $response->assertOk()
        ->assertViewIs('pages.dashboard.monitoring-and-analytic.sla-monitoring.index')
        ->assertViewHasAll([
            'filters',
            'summary',
            'activeAssignments',
            'breachLogs',
            'officerEvaluation',
            'priorityBreakdown',
            'workloadDistribution',
            'filterOptions',
        ]);
})->with([
    'admin' => [UserRole::Admin],
    'management' => [UserRole::Management],
    'supervisor' => [UserRole::Supervisor],
]);

it('shows an overdue assignment in the active table and breach history', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $this->travelTo($now);

    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $technician = User::factory()->withRole(UserRole::Technician)->create(['name' => 'Teknisi Uji']);
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $technician->id]);
    $priority = ReportPriority::factory()->high()->create(['name' => 'Prioritas Uji']);
    $ticketNumber = 'RPT-SLA-OVERDUE-004';
    $report = Report::factory()->assigned($supervisor)->create([
        'ticket_number' => $ticketNumber,
        'priority_id' => $priority->id,
    ]);
    $assignment = Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => AssignmentStatus::InProgress,
        'created_at' => $now->copy()->subDays(2),
        'sla_response_due_at' => $now->copy()->subDays(2)->addHour(),
        'sla_resolution_due_at' => $now->copy()->subHour(),
    ]);

    $response = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('monitoring-and-analytic.sla-monitoring.index'));

    $response->assertOk()
        ->assertSee($ticketNumber)
        ->assertSee(SlaComplianceStatus::Breached->label())
        ->assertSee('Riwayat Pelanggaran SLA');

    $historyContent = Str::after($response->getContent(), 'Riwayat Pelanggaran SLA');
    expect($historyContent)->toContain($ticketNumber);

    $this->assertDatabaseHas('sla_logs', [
        'assignment_id' => $assignment->id,
        'compliance_status' => SlaComplianceStatus::Breached->value,
    ]);
});

it('rejects a filter whose end date is before its start date', function (): void {
    $role = Role::factory()->create([
        'slug' => UserRole::Admin->value,
        'name' => UserRole::Admin->label(),
    ]);
    $user = User::factory()->create(['role_id' => $role->id]);

    $response = $this->actingAs($user)->get(route('monitoring-and-analytic.sla-monitoring.index', [
        'start_date' => '2026-11-29',
        'end_date' => '2026-11-28',
    ]));

    $response->assertSessionHasErrors('end_date');
});
