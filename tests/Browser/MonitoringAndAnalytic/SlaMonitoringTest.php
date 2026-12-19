<?php

/**
 * Strategi Pengujian
 *
 * Tujuan/PBI/UAT: PBI-MNT-05, UAT-MNT-05-01 sampai UAT-MNT-05-05; memverifikasi pemantauan status,
 * pencatatan breach dan notifikasi, evaluasi kepatuhan, filter, serta imutabilitas audit log.
 * Pendekatan: black-box end-to-end menggunakan browser; setiap alur memeriksa UI dan state database.
 *
 * Partisi ekuivalensi:
 * - Assignment aktif on-track dibedakan dari assignment aktif overdue.
 * - Log selesai Met dibedakan dari log Breached; kombinasi 1:1 harus menghasilkan 50%.
 * - Supervisor/Management/Admin berhak membuka halaman; Technician dan FacilityUser ditolak.
 * - Filter teknisi, prioritas, dan periode diterapkan satu per satu maupun bersamaan.
 *
 * Nilai batas: assignment selesai tepat pada sla_resolution_due_at harus Met; selesai satu detik
 * setelah tenggat harus Breached. Periode yang tidak mencakup data menampilkan kondisi kosong.
 *
 * Skenario:
 * - Happy path: UAT-01 menampilkan status dan waktu on-track/overdue; UAT-02 sinkronisasi otomatis
 *   mencatat delay_minutes serta mengirim peringatan; UAT-03 menampilkan kepatuhan 50% dan memeriksa
 *   batas tenggat; UAT-04 memfilter teknisi, prioritas, periode, kombinasi, dan periode kosong.
 * - Negative path: UAT-05 tidak menyediakan aksi ubah/hapus; request PUT dan DELETE ditolak.
 * - RBAC: Technician dan FacilityUser tidak dapat membuka SLA Monitoring.
 *
 * Data uji: role Supervisor, Management, Admin, Technician, dan FacilityUser; prioritas High/Medium/Low;
 * assignment InProgress/Completed; SLA due di masa depan, lampau, tepat tenggat, dan lewat satu
 * detik; SlaLog Met/Breached; serta notifikasi SLA.
 */
use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\SlaComplianceStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\Notification;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\SlaLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

function createSlaMonitoringDuskUser(UserRole $role, string $name): User
{
    return User::factory()->withRole($role)->create(['name' => $name]);
}

function createSlaMonitoringDuskAssignment(
    User $supervisor,
    MaintenanceOfficer $officer,
    ReportPriority $priority,
    string $ticketNumber,
    AssignmentStatus $status,
    Carbon $dueAt,
    ?Carbon $completedAt = null,
): Assignment {
    $report = Report::factory()->assigned($supervisor)->create([
        'ticket_number' => $ticketNumber,
        'priority_id' => $priority->id,
    ]);

    return Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => $status,
        'created_at' => $dueAt->copy()->subDays(3),
        'sla_response_due_at' => $dueAt->copy()->subHours(2),
        'sla_resolution_due_at' => $dueAt,
        'completed_at' => $completedAt,
    ]);
}

/**
 * @return array{assignment: Assignment, slaLog: SlaLog}
 */
function createSlaMonitoringDuskBreach(
    User $supervisor,
    MaintenanceOfficer $officer,
    ReportPriority $priority,
    string $ticketNumber,
    Carbon $dueAt,
): array {
    $assignment = createSlaMonitoringDuskAssignment(
        $supervisor,
        $officer,
        $priority,
        $ticketNumber,
        AssignmentStatus::Completed,
        $dueAt,
        $dueAt->copy()->addMinutes(10),
    );
    $slaLog = SlaLog::factory()->breached()->create([
        'assignment_id' => $assignment->id,
    ]);

    return compact('assignment', 'slaLog');
}

function setSlaMonitoringFilterPeriod(Browser $browser, string $startDate, string $endDate): void
{
    $browser->script([
        "document.querySelector('[dusk=\"sla-filter-start-date\"]').value = '{$startDate}';",
        "document.querySelector('[dusk=\"sla-filter-end-date\"]').value = '{$endDate}';",
    ]);
}

function formatSlaDelayForDusk(int $delayMinutes): string
{
    return intdiv($delayMinutes, 60).' jam '.($delayMinutes % 60).' menit';
}

test('UAT-MNT-05-01 supervisor dan management melihat status serta waktu SLA yang sesuai data', function () {
    $supervisor = createSlaMonitoringDuskUser(UserRole::Supervisor, 'Supervisor SLA Monitoring');
    $management = createSlaMonitoringDuskUser(UserRole::Management, 'Management SLA Monitoring');
    $technician = createSlaMonitoringDuskUser(UserRole::Technician, 'Teknisi SLA Monitoring');
    $officer = MaintenanceOfficer::factory()->for($technician)->create();
    $priority = ReportPriority::factory()->high()->create();
    $onTrackDueAt = now()->addDays(3);
    $overdueDueAt = now()->subHours(3)->subMinutes(20);
    $onTrackAssignment = createSlaMonitoringDuskAssignment(
        $supervisor,
        $officer,
        $priority,
        'RPT-SLA-MNT05-001',
        AssignmentStatus::InProgress,
        $onTrackDueAt,
    );
    $overdueAssignment = createSlaMonitoringDuskAssignment(
        $supervisor,
        $officer,
        $priority,
        'RPT-SLA-MNT05-002',
        AssignmentStatus::InProgress,
        $overdueDueAt,
    );
    $onTrackRemainingText = '';
    $overdueRemainingText = '';
    $overdueBreachDelayText = '';

    $this->browse(function (Browser $browser) use (
        $supervisor,
        $management,
        $onTrackAssignment,
        $overdueAssignment,
        &$onTrackRemainingText,
        &$overdueRemainingText,
        &$overdueBreachDelayText,
    ): void {
        foreach ([$supervisor, $management] as $user) {
            $browser->loginAs($user)
                ->visit(route('monitoring-and-analytic.sla-monitoring.index'))
                ->assertSeeIn('@sla-active-assignment-'.$onTrackAssignment->id, $onTrackAssignment->report->ticket_number)
                ->assertSeeIn(
                    '@sla-active-assignment-'.$onTrackAssignment->id,
                    $onTrackAssignment->sla_resolution_due_at->format('d M Y, H:i'),
                )
                ->assertSeeIn('@sla-assignment-status-'.$onTrackAssignment->id, SlaComplianceStatus::OnTrack->label())
                ->assertSeeIn('@sla-assignment-remaining-'.$onTrackAssignment->id, 'jam')
                ->assertSeeIn('@sla-active-assignment-'.$overdueAssignment->id, $overdueAssignment->report->ticket_number)
                ->assertSeeIn('@sla-assignment-status-'.$overdueAssignment->id, SlaComplianceStatus::Breached->label())
                ->assertSeeIn('@sla-assignment-remaining-'.$overdueAssignment->id, 'Terlambat')
                ->assertSeeIn('@sla-breach-delay-'.$overdueAssignment->id, 'jam');

            $onTrackRemainingText = $browser->text('@sla-assignment-remaining-'.$onTrackAssignment->id);
            $overdueRemainingText = $browser->text('@sla-assignment-remaining-'.$overdueAssignment->id);
            $overdueBreachDelayText = $browser->text('@sla-breach-delay-'.$overdueAssignment->id);
        }
    });

    $remainingParts = [];
    expect(preg_match('/^(\d+) jam (\d+) menit$/', $onTrackRemainingText, $remainingParts))->toBe(1);
    $displayedRemainingMinutes = ((int) $remainingParts[1] * 60) + (int) $remainingParts[2];
    $remainingMinutesFromDatabaseDeadline = (int) floor(
        ($onTrackAssignment->fresh()->sla_resolution_due_at->getTimestamp() - time()) / 60
    );

    expect(abs($displayedRemainingMinutes - $remainingMinutesFromDatabaseDeadline))->toBeLessThanOrEqual(1);

    $overdueParts = [];
    expect(preg_match('/^Terlambat (\d+) jam (\d+) menit$/', $overdueRemainingText, $overdueParts))->toBe(1);
    $displayedOverdueMinutes = ((int) $overdueParts[1] * 60) + (int) $overdueParts[2];
    $overdueMinutesFromDatabaseDeadline = (int) ceil(
        (time() - $overdueAssignment->fresh()->sla_resolution_due_at->getTimestamp()) / 60
    );

    expect(abs($displayedOverdueMinutes - $overdueMinutesFromDatabaseDeadline))->toBeLessThanOrEqual(1);

    $onTrackLog = SlaLog::query()->where('assignment_id', $onTrackAssignment->id)->firstOrFail();
    $overdueLog = SlaLog::query()->where('assignment_id', $overdueAssignment->id)->firstOrFail();

    $this->assertDatabaseHas('sla_logs', [
        'id' => $onTrackLog->id,
        'compliance_status' => SlaComplianceStatus::OnTrack->value,
    ]);
    $this->assertDatabaseHas('sla_logs', [
        'id' => $overdueLog->id,
        'compliance_status' => SlaComplianceStatus::Breached->value,
        'delay_minutes' => $overdueLog->delay_minutes,
    ]);
    expect($overdueLog->delay_minutes)->toBeGreaterThan(0);
    expect($overdueBreachDelayText)->toBe(formatSlaDelayForDusk($overdueLog->delay_minutes));
});

test('UAT-MNT-05-02 sinkronisasi overdue mencatat keterlambatan dan mengirim notifikasi SLA', function () {
    $supervisor = createSlaMonitoringDuskUser(UserRole::Supervisor, 'Supervisor SLA Breach');
    $management = createSlaMonitoringDuskUser(UserRole::Management, 'Management SLA Breach');
    $technician = createSlaMonitoringDuskUser(UserRole::Technician, 'Teknisi SLA Breach');
    $officer = MaintenanceOfficer::factory()->for($technician)->create();
    $priority = ReportPriority::factory()->high()->create();
    $ticketNumber = 'RPT-SLA-MNT05-003';
    $assignment = createSlaMonitoringDuskAssignment(
        $supervisor,
        $officer,
        $priority,
        $ticketNumber,
        AssignmentStatus::InProgress,
        now()->subMinutes(47),
    );

    $this->artisan('sla:sync')
        ->expectsOutput('Log dibuat: 1; diperbarui: 0; pelanggaran baru: 1.')
        ->assertSuccessful();

    $slaLogId = SlaLog::query()->where('assignment_id', $assignment->id)->value('id');
    expect($slaLogId)->not->toBeNull();
    $this->assertDatabaseHas('notifications', [
        'user_id' => $technician->id,
        'type' => NotificationType::SlaWarning->value,
        'title' => 'Peringatan SLA',
        'message' => "Tenggat penyelesaian laporan #{$ticketNumber} telah terlewati.",
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $supervisor->id,
        'type' => NotificationType::SlaWarning->value,
        'title' => 'Peringatan SLA',
        'message' => "Tenggat penyelesaian laporan #{$ticketNumber} telah terlewati.",
    ]);

    $displayedDelayText = '';
    $this->browse(function (Browser $browser) use ($supervisor, $management, $assignment, $slaLogId, &$displayedDelayText): void {
        foreach ([$supervisor, $management] as $user) {
            $browser->loginAs($user)
                ->visit(route('monitoring-and-analytic.sla-monitoring.index'))
                ->assertSeeIn('@sla-active-assignment-'.$assignment->id, SlaComplianceStatus::Breached->label())
                ->assertSeeIn('@sla-active-assignment-'.$assignment->id, 'Terlambat')
                ->assertSeeIn('@sla-breach-log-'.$slaLogId, $assignment->report->ticket_number);

            $displayedDelayText = $browser->text('@sla-breach-delay-'.$assignment->id);
        }
    });

    $slaLog = SlaLog::query()->findOrFail($slaLogId);
    expect($slaLog->compliance_status)->toBe(SlaComplianceStatus::Breached)
        ->and($slaLog->delay_minutes)->toBeGreaterThan(0)
        ->and($slaLog->breach_logged_at)->not->toBeNull()
        ->and($displayedDelayText)->toBe(formatSlaDelayForDusk($slaLog->delay_minutes));

    $this->assertDatabaseHas('sla_logs', [
        'id' => $slaLog->id,
        'assignment_id' => $assignment->id,
        'compliance_status' => SlaComplianceStatus::Breached->value,
        'delay_minutes' => $slaLog->delay_minutes,
    ]);

    expect(Notification::query()->where('type', NotificationType::SlaWarning->value)->count())->toBe(2);
});

test('UAT-MNT-05-03 kepatuhan 1:1 menghasilkan 50 persen dan membedakan batas tenggat', function () {
    $supervisor = createSlaMonitoringDuskUser(UserRole::Supervisor, 'Supervisor SLA Compliance');
    $management = createSlaMonitoringDuskUser(UserRole::Management, 'Management SLA Compliance');
    $technician = createSlaMonitoringDuskUser(UserRole::Technician, 'Teknisi SLA Compliance');
    $officer = MaintenanceOfficer::factory()->for($technician)->create();
    $priority = ReportPriority::factory()->medium()->create();
    $dueAt = now()->subHours(5)->startOfMinute();
    $metAssignment = createSlaMonitoringDuskAssignment(
        $supervisor,
        $officer,
        $priority,
        'RPT-SLA-MNT05-004',
        AssignmentStatus::Completed,
        $dueAt,
        $dueAt->copy(),
    );
    $breachedAssignment = createSlaMonitoringDuskAssignment(
        $supervisor,
        $officer,
        $priority,
        'RPT-SLA-MNT05-005',
        AssignmentStatus::Completed,
        $dueAt,
        $dueAt->copy()->addSecond(),
    );
    $metLog = SlaLog::factory()->met()->create(['assignment_id' => $metAssignment->id]);
    $breachedLog = SlaLog::factory()->breached()->create(['assignment_id' => $breachedAssignment->id]);

    $this->browse(function (Browser $browser) use ($management, $breachedAssignment, $metLog, $breachedLog): void {
        $browser->loginAs($management)
            ->visit(route('monitoring-and-analytic.sla-monitoring.index'))
            ->assertSeeIn('@sla-compliance-rate', '50,0%')
            ->assertSeeIn('@sla-breach-log-'.$breachedLog->id, $breachedAssignment->report->ticket_number)
            ->assertMissing('@sla-breach-log-'.$metLog->id)
            ->assertSeeIn('@sla-breach-delay-'.$breachedAssignment->id, '0 jam 0 menit');
    });

    $this->assertDatabaseHas('sla_logs', [
        'id' => $metLog->id,
        'assignment_id' => $metAssignment->id,
        'compliance_status' => SlaComplianceStatus::Met->value,
    ]);
    $this->assertDatabaseHas('sla_logs', [
        'id' => $breachedLog->id,
        'assignment_id' => $breachedAssignment->id,
        'compliance_status' => SlaComplianceStatus::Breached->value,
        'delay_minutes' => 0,
    ]);
    expect($metAssignment->fresh()->completed_at?->equalTo($dueAt))->toBeTrue()
        ->and($breachedAssignment->fresh()->completed_at?->equalTo($dueAt->copy()->addSecond()))->toBeTrue();
});

test('UAT-MNT-05-04 filter teknisi prioritas periode kombinasi dan periode kosong bekerja', function () {
    $supervisor = createSlaMonitoringDuskUser(UserRole::Supervisor, 'Supervisor SLA Filters');
    $management = createSlaMonitoringDuskUser(UserRole::Management, 'Management SLA Filters');
    $technicianOne = createSlaMonitoringDuskUser(UserRole::Technician, 'Teknisi SLA Filter Satu');
    $technicianTwo = createSlaMonitoringDuskUser(UserRole::Technician, 'Teknisi SLA Filter Dua');
    $officerOne = MaintenanceOfficer::factory()->for($technicianOne)->create();
    $officerTwo = MaintenanceOfficer::factory()->for($technicianTwo)->create();
    $highPriority = ReportPriority::factory()->high()->create();
    $lowPriority = ReportPriority::factory()->low()->create();
    $targetDay = now()->subDays(3)->startOfDay()->addHours(12);
    $outsideDay = $targetDay->copy()->subDay();

    $matching = createSlaMonitoringDuskBreach(
        $supervisor,
        $officerOne,
        $highPriority,
        'RPT-SLA-FILTER-MATCH',
        $targetDay,
    );
    $wrongPriority = createSlaMonitoringDuskBreach(
        $supervisor,
        $officerOne,
        $lowPriority,
        'RPT-SLA-FILTER-PRIORITY',
        $targetDay,
    );
    $wrongOfficer = createSlaMonitoringDuskBreach(
        $supervisor,
        $officerTwo,
        $highPriority,
        'RPT-SLA-FILTER-OFFICER',
        $targetDay,
    );
    $outsidePeriod = createSlaMonitoringDuskBreach(
        $supervisor,
        $officerOne,
        $highPriority,
        'RPT-SLA-FILTER-PERIOD',
        $outsideDay,
    );
    $matchingLogId = $matching['slaLog']->id;
    $wrongPriorityLogId = $wrongPriority['slaLog']->id;
    $wrongOfficerLogId = $wrongOfficer['slaLog']->id;
    $outsidePeriodLogId = $outsidePeriod['slaLog']->id;
    $targetDate = $targetDay->toDateString();
    $outsideDate = now()->addMonths(3)->toDateString();

    $this->browse(function (Browser $browser) use (
        $management,
        $officerOne,
        $highPriority,
        $matchingLogId,
        $wrongPriorityLogId,
        $wrongOfficerLogId,
        $outsidePeriodLogId,
        $targetDate,
        $outsideDate,
    ): void {
        $browser->loginAs($management)
            ->visit(route('monitoring-and-analytic.sla-monitoring.index'))
            ->select('@sla-filter-officer', (string) $officerOne->id)
            ->clickAndWaitForReload('@sla-filter-submit')
            ->assertPresent('@sla-breach-log-'.$matchingLogId)
            ->assertPresent('@sla-breach-log-'.$wrongPriorityLogId)
            ->assertPresent('@sla-breach-log-'.$outsidePeriodLogId)
            ->assertMissing('@sla-breach-log-'.$wrongOfficerLogId)
            ->visit(route('monitoring-and-analytic.sla-monitoring.index'))
            ->select('@sla-filter-priority', (string) $highPriority->id)
            ->clickAndWaitForReload('@sla-filter-submit')
            ->assertPresent('@sla-breach-log-'.$matchingLogId)
            ->assertPresent('@sla-breach-log-'.$wrongOfficerLogId)
            ->assertPresent('@sla-breach-log-'.$outsidePeriodLogId)
            ->assertMissing('@sla-breach-log-'.$wrongPriorityLogId)
            ->visit(route('monitoring-and-analytic.sla-monitoring.index'));

        setSlaMonitoringFilterPeriod($browser, $targetDate, $targetDate);
        $browser->clickAndWaitForReload('@sla-filter-submit')
            ->assertPresent('@sla-breach-log-'.$matchingLogId)
            ->assertPresent('@sla-breach-log-'.$wrongPriorityLogId)
            ->assertPresent('@sla-breach-log-'.$wrongOfficerLogId)
            ->assertMissing('@sla-breach-log-'.$outsidePeriodLogId)
            ->visit(route('monitoring-and-analytic.sla-monitoring.index'))
            ->select('@sla-filter-officer', (string) $officerOne->id)
            ->select('@sla-filter-priority', (string) $highPriority->id);

        setSlaMonitoringFilterPeriod($browser, $targetDate, $targetDate);
        $browser->clickAndWaitForReload('@sla-filter-submit')
            ->assertPresent('@sla-breach-log-'.$matchingLogId)
            ->assertMissing('@sla-breach-log-'.$wrongPriorityLogId)
            ->assertMissing('@sla-breach-log-'.$wrongOfficerLogId)
            ->assertMissing('@sla-breach-log-'.$outsidePeriodLogId)
            ->visit(route('monitoring-and-analytic.sla-monitoring.index'));

        setSlaMonitoringFilterPeriod($browser, $outsideDate, $outsideDate);
        $browser->clickAndWaitForReload('@sla-filter-submit')
            ->assertSee('Tidak ada penugasan aktif')
            ->assertSee('Belum ada pelanggaran SLA')
            ->assertMissing('@sla-breach-log-'.$matchingLogId)
            ->assertMissing('@sla-breach-log-'.$wrongPriorityLogId)
            ->assertMissing('@sla-breach-log-'.$wrongOfficerLogId)
            ->assertMissing('@sla-breach-log-'.$outsidePeriodLogId);
    });

    foreach ([$matching, $wrongPriority, $wrongOfficer, $outsidePeriod] as $outcome) {
        $this->assertDatabaseHas('sla_logs', [
            'id' => $outcome['slaLog']->id,
            'assignment_id' => $outcome['assignment']->id,
            'compliance_status' => SlaComplianceStatus::Breached->value,
        ]);
    }

    $this->assertDatabaseHas('reports', [
        'id' => $matching['assignment']->report_id,
        'priority_id' => $highPriority->id,
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $wrongPriority['assignment']->report_id,
        'priority_id' => $lowPriority->id,
    ]);
    $this->assertDatabaseHas('assignments', [
        'id' => $wrongOfficer['assignment']->id,
        'officer_id' => $officerTwo->id,
    ]);
});

test('UAT-MNT-05-05 breach log hanya dapat dibaca dan request ubah hapus ditolak', function () {
    $supervisor = createSlaMonitoringDuskUser(UserRole::Supervisor, 'Supervisor SLA Audit');
    $admin = createSlaMonitoringDuskUser(UserRole::Admin, 'Admin SLA Audit');
    $technician = createSlaMonitoringDuskUser(UserRole::Technician, 'Teknisi SLA Audit');
    $officer = MaintenanceOfficer::factory()->for($technician)->create();
    $priority = ReportPriority::factory()->high()->create();
    $breach = createSlaMonitoringDuskBreach(
        $supervisor,
        $officer,
        $priority,
        'RPT-SLA-MNT05-006',
        now()->subDays(2),
    );
    $slaLog = $breach['slaLog'];

    $this->browse(function (Browser $browser) use ($admin, $slaLog): void {
        $browser->loginAs($admin)
            ->visit(route('monitoring-and-analytic.sla-monitoring.index'))
            ->assertPresent('@sla-breach-log-'.$slaLog->id);

        $actionCount = $browser->script(
            "return document.querySelector('[dusk=\"sla-breach-log-{$slaLog->id}\"]').querySelectorAll('a, button, form').length;"
        )[0];

        expect($actionCount)->toBe(0);
    });

    $this->actingAs($admin)
        ->put(route('monitoring-and-analytic.sla-monitoring.index'), ['compliance_status' => SlaComplianceStatus::Met->value])
        ->assertMethodNotAllowed();
    $this->actingAs($admin)
        ->delete(route('monitoring-and-analytic.sla-monitoring.index'))
        ->assertMethodNotAllowed();

    $this->assertModelExists($slaLog);
    $this->assertDatabaseHas('sla_logs', [
        'id' => $slaLog->id,
        'compliance_status' => SlaComplianceStatus::Breached->value,
    ]);
});

test('teknisi dan pelapor tidak dapat membuka halaman SLA Monitoring', function () {
    $technician = createSlaMonitoringDuskUser(UserRole::Technician, 'Teknisi SLA RBAC');
    $reporter = createSlaMonitoringDuskUser(UserRole::FacilityUser, 'Pelapor SLA RBAC');

    $this->browse(function (Browser $browser) use ($technician, $reporter): void {
        foreach ([$technician, $reporter] as $user) {
            $browser->loginAs($user)
                ->visit(route('monitoring-and-analytic.sla-monitoring.index'))
                ->assertSee('403');
        }
    });

    $this->actingAs($technician)
        ->get(route('monitoring-and-analytic.sla-monitoring.index'))
        ->assertForbidden();
    $this->actingAs($reporter)
        ->get(route('monitoring-and-analytic.sla-monitoring.index'))
        ->assertForbidden();

    $this->assertDatabaseCount('sla_logs', 0);
});
