<?php

/**
 * Strategi Pengujian
 *
 * Tujuan/PBI/UAT: PBI-MNT-03 (TUBES-21), UAT-MNT-03-01 sampai UAT-MNT-03-06.
 * UAT-01 memeriksa isolasi tugas; UAT-02 detail instruksi, lokasi, dan bukti; UAT-03
 * penerimaan dan mulai kerja; UAT-04 penolakan; UAT-05 penyelesaian tanpa data perbaikan;
 * UAT-06 penyelesaian setelah data perbaikan tersedia.
 * Pendekatan: black-box end-to-end melalui browser; memeriksa tampilan, navigasi, perubahan database,
 * dan notifikasi yang terlihat sebagai side effect.
 *
 * Partisi ekuivalensi:
 * - Alasan penolakan terisi diterima dan tersimpan; alasan kosong ditolak validasi tanpa mengubah tugas.
 * - Tugas milik teknisi yang login terlihat; tugas milik teknisi lain tidak terlihat.
 *
 * Nilai batas/status: Assigned dapat diterima atau ditolak; Accepted dapat dimulai; In Progress
 * tanpa Repair tidak dapat diselesaikan; In Progress dengan Repair dapat diselesaikan; Completed
 * tidak menyediakan aksi teknisi. Pengiriman langsung untuk melompati transisi status ditolak.
 *
 * Skenario:
 * - Happy path: teknisi hanya melihat tugas miliknya; menerima tugas; menolak tugas dengan alasan dan
 *   laporan kembali Verified; memulai pengerjaan; menyelesaikan tugas setelah data perbaikan tersedia
 *   dan pelapor mendapat notifikasi.
 * - Negative path: alasan penolakan kosong ditolak; aksi yang melompati transisi status ditolak.
 * - RBAC: Supervisor dan pengguna non-teknisi tidak dapat membuka halaman atau menggunakan aksi teknisi.
 *
 * Data uji: role Technician dan Supervisor; assignment berstatus Assigned, Accepted, In Progress,
 * dan Completed; alasan kosong/non-kosong; serta laporan dan data perbaikan terkait.
 */
use App\Enums\AssignmentStatus;
use App\Enums\EvidenceMediaType;
use App\Enums\FacilityCondition;
use App\Enums\NotificationType;
use App\Enums\RepairExecutionStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\Repair;
use App\Models\Report;
use App\Models\ReportEvidence;
use App\Models\User;
use App\Services\Repair\repairs\RepairService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

/**
 * @return array{
 *     technician: User,
 *     officer: MaintenanceOfficer,
 *     supervisor: User,
 *     reporter: User,
 *     report: Report,
 *     assignment: Assignment
 * }
 */
function createTechnicianTaskDuskRecords(
    AssignmentStatus $status = AssignmentStatus::Assigned
): array {
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $officer = MaintenanceOfficer::factory()->for($technician)->create();
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $reporter = User::factory()->create();

    $report = match ($status) {
        AssignmentStatus::InProgress => Report::factory()->inProgress()->create([
            'reporter_id' => $reporter->id,
        ]),
        AssignmentStatus::Completed => Report::factory()->completed()->create([
            'reporter_id' => $reporter->id,
        ]),
        default => Report::factory()->assigned($supervisor)->create([
            'reporter_id' => $reporter->id,
        ]),
    };

    $assignment = Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => $status,
        'accepted_at' => in_array($status, [
            AssignmentStatus::Accepted,
            AssignmentStatus::InProgress,
            AssignmentStatus::Completed,
        ], true) ? now()->subMinutes(5) : null,
        'started_at' => in_array($status, [
            AssignmentStatus::InProgress,
            AssignmentStatus::Completed,
        ], true) ? now()->subMinutes(2) : null,
        'completed_at' => $status === AssignmentStatus::Completed ? now() : null,
    ]);

    return compact('technician', 'officer', 'supervisor', 'reporter', 'report', 'assignment');
}

test('teknisi hanya melihat tugas miliknya sendiri', function () {
    $ownTask = createTechnicianTaskDuskRecords();
    $otherTask = createTechnicianTaskDuskRecords();

    $this->browse(function (Browser $browser) use ($ownTask, $otherTask): void {
        $browser->loginAs($ownTask['technician'])
            ->visit(route('maintenance.assignments.my-tasks.index'))
            ->assertSeeIn('@technician-task-card-'.$ownTask['assignment']->id, $ownTask['report']->ticket_number)
            ->assertDontSee($otherTask['report']->ticket_number);
    });
});

test('teknisi menerima tugas yang ditugaskan kepadanya', function () {
    $task = createTechnicianTaskDuskRecords();

    $this->browse(function (Browser $browser) use ($task): void {
        $browser->loginAs($task['technician'])
            ->visit(route('maintenance.assignments.my-tasks.index'))
            ->click('@technician-task-detail-'.$task['assignment']->id)
            ->assertPathIs('/dashboard/maintenance/my-tasks/'.$task['assignment']->id)
            ->assertSee(AssignmentStatus::Assigned->label())
            ->clickAndWaitForReload('@technician-task-accept')
            ->assertSee(AssignmentStatus::Accepted->label());
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Accepted->value,
    ]);
    expect($task['assignment']->fresh()->accepted_at)->not->toBeNull();
});

test('detail tugas menampilkan instruksi lokasi dan bukti laporan', function () {
    $task = createTechnicianTaskDuskRecords();
    $instruction = 'Periksa sambungan dan dokumentasikan tindakan.';
    $task['assignment']->update(['instruction_notes' => $instruction]);

    $filePath = 'report-evidences/'.$task['report']->id.'/technician-task-proof.png';
    $imageContents = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0D8AAAAASUVORK5CYII=',
        true,
    );
    expect($imageContents)->toBeString();
    expect(Storage::disk('local')->put($filePath, $imageContents))->toBeTrue();

    $evidence = ReportEvidence::query()->create([
        'report_id' => $task['report']->id,
        'uploaded_by' => $task['reporter']->id,
        'file_path' => $filePath,
        'original_name' => 'kerusakan.png',
        'mime_type' => 'image/png',
        'media_type' => EvidenceMediaType::Image,
        'file_size' => strlen($imageContents),
        'caption' => 'Kondisi sebelum perbaikan',
    ]);

    try {
        $this->browse(function (Browser $browser) use ($task, $instruction, $evidence): void {
            $browser->loginAs($task['technician'])
                ->visit(route('maintenance.assignments.my-tasks.show', $task['assignment']))
                ->assertSeeIn('@technician-task-instructions', $instruction)
                ->assertSeeIn('@technician-task-location', $task['report']->location->name)
                ->assertSeeIn('@technician-task-evidence-'.$evidence->id, $evidence->original_name)
                ->assertPresent('@technician-task-evidence-preview-'.$evidence->id)
                ->assertAttribute(
                    '@technician-task-evidence-preview-'.$evidence->id,
                    'src',
                    route('reporting.report-evidence.stream', $evidence),
                );
        });
    } finally {
        Storage::disk('local')->delete($filePath);
    }
});

test('alasan penolakan kosong ditolak tanpa melepas tugas', function () {
    $task = createTechnicianTaskDuskRecords();

    $this->browse(function (Browser $browser) use ($task): void {
        $browser->loginAs($task['technician'])
            ->visit(route('maintenance.assignments.my-tasks.show', $task['assignment']))
            ->click('@technician-task-reject-open');

        $browser->script("document.querySelector('[dusk=\"technician-task-reject-form\"]').noValidate = true;");
        $browser->clickAndWaitForReload('@technician-task-reject-submit')
            ->assertSee('Alasan penolakan penugasan wajib diisi.');
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Assigned->value,
        'rejection_or_cancel_reason' => null,
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::Assigned->value,
    ]);
});

test('teknisi menolak tugas dengan alasan dan laporan kembali verified', function () {
    $task = createTechnicianTaskDuskRecords();
    $reason = 'Tidak sesuai keahlian teknisi.';

    $this->browse(function (Browser $browser) use ($task, $reason): void {
        $browser->loginAs($task['technician'])
            ->visit(route('maintenance.assignments.my-tasks.show', $task['assignment']))
            ->click('@technician-task-reject-open')
            ->type('@technician-task-reject-reason', $reason)
            ->clickAndWaitForReload('@technician-task-reject-submit')
            ->assertSee(AssignmentStatus::RejectedByOfficer->label())
            ->assertSee($reason);
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::RejectedByOfficer->value,
        'rejection_or_cancel_reason' => $reason,
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::Verified->value,
    ]);
});

test('teknisi memulai tugas yang telah diterima', function () {
    $task = createTechnicianTaskDuskRecords(AssignmentStatus::Accepted);

    $this->browse(function (Browser $browser) use ($task): void {
        $browser->loginAs($task['technician'])
            ->visit(route('maintenance.assignments.my-tasks.show', $task['assignment']))
            ->assertSee(AssignmentStatus::Accepted->label())
            ->clickAndWaitForReload('@technician-task-start')
            ->assertSee(AssignmentStatus::InProgress->label());
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::InProgress->value,
    ]);
    expect($task['assignment']->fresh()->started_at)->not->toBeNull();
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::InProgress->value,
    ]);
});

test('teknisi menyelesaikan tugas dan pelapor mendapat notifikasi', function () {
    $task = createTechnicianTaskDuskRecords(AssignmentStatus::InProgress);
    $task['report']->facility->update(['condition' => FacilityCondition::OutOfOrder]);
    $repair = Repair::query()->create([
        'assignment_id' => $task['assignment']->id,
        'report_id' => $task['report']->id,
        'facility_id' => $task['report']->facility_id,
        'officer_id' => $task['officer']->id,
        'started_at' => now()->subHour(),
        'technical_action' => 'Mengganti komponen yang rusak.',
    ]);
    app(RepairService::class)->complete($repair, [
        'repair_result' => 'Komponen berfungsi normal setelah penggantian.',
        'resulting_facility_condition' => FacilityCondition::Good,
    ]);

    $this->browse(function (Browser $browser) use ($task): void {
        $browser->loginAs($task['technician'])
            ->visit(route('maintenance.assignments.my-tasks.show', $task['assignment']))
            ->assertSee(AssignmentStatus::InProgress->label())
            ->clickAndWaitForReload('@technician-task-complete')
            ->assertSee(AssignmentStatus::Completed->label());
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Completed->value,
    ]);
    expect($task['assignment']->fresh()->completed_at)->not->toBeNull();
    $this->assertDatabaseHas('repairs', [
        'id' => $repair->id,
        'status' => RepairExecutionStatus::Completed->value,
        'resulting_facility_condition' => FacilityCondition::Good->value,
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::Completed->value,
    ]);
    $this->assertDatabaseHas('facilities', [
        'id' => $task['report']->facility_id,
        'condition' => FacilityCondition::Good->value,
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $task['reporter']->id,
        'type' => NotificationType::ReportStatusChanged->value,
        'title' => 'Status Laporan Berubah',
    ]);
});

test('tugas tidak dapat diselesaikan sebelum data repair dibuat', function () {
    $task = createTechnicianTaskDuskRecords(AssignmentStatus::InProgress);

    $this->browse(function (Browser $browser) use ($task): void {
        $browser->loginAs($task['technician'])
            ->visit(route('maintenance.assignments.my-tasks.show', $task['assignment']))
            ->assertPresent('@technician-task-repair-required')
            ->assertDisabled('@technician-task-complete')
            ->assertSee('Isi data pelaksanaan perbaikan terlebih dahulu sebelum menyelesaikan tugas.')
            ->waitForReload(function (Browser $browser): void {
                $browser->script(
                    "document.querySelector('[dusk=\"technician-task-progress-form\"]').submit();"
                );
            })
            ->assertSee('Tugas belum bisa diselesaikan karena data pelaksanaan perbaikan belum diisi.');
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::InProgress->value,
        'completed_at' => null,
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::InProgress->value,
    ]);
    $this->assertDatabaseMissing('repairs', [
        'assignment_id' => $task['assignment']->id,
    ]);
});

test('aksi tugas mengikuti status dan transisi status tidak dapat dilompati', function () {
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $officer = MaintenanceOfficer::factory()->for($technician)->create();
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $reporter = User::factory()->create();
    $assignments = [];

    foreach ([
        AssignmentStatus::Assigned,
        AssignmentStatus::Accepted,
        AssignmentStatus::InProgress,
        AssignmentStatus::Completed,
    ] as $status) {
        $report = match ($status) {
            AssignmentStatus::InProgress => Report::factory()->inProgress()->create([
                'reporter_id' => $reporter->id,
            ]),
            AssignmentStatus::Completed => Report::factory()->completed()->create([
                'reporter_id' => $reporter->id,
            ]),
            default => Report::factory()->assigned($supervisor)->create([
                'reporter_id' => $reporter->id,
            ]),
        };
        $assignments[$status->value] = Assignment::factory()->create([
            'report_id' => $report->id,
            'officer_id' => $officer->id,
            'assigned_by' => $supervisor->id,
            'status' => $status,
            'accepted_at' => in_array($status, [
                AssignmentStatus::Accepted,
                AssignmentStatus::InProgress,
                AssignmentStatus::Completed,
            ], true) ? now()->subMinutes(5) : null,
            'started_at' => in_array($status, [
                AssignmentStatus::InProgress,
                AssignmentStatus::Completed,
            ], true) ? now()->subMinutes(2) : null,
            'completed_at' => $status === AssignmentStatus::Completed ? now() : null,
        ]);
    }

    $inProgressAssignment = $assignments[AssignmentStatus::InProgress->value];
    Repair::query()->create([
        'assignment_id' => $inProgressAssignment->id,
        'report_id' => $inProgressAssignment->report_id,
        'facility_id' => $inProgressAssignment->report->facility_id,
        'officer_id' => $officer->id,
        'started_at' => now()->subHour(),
        'technical_action' => 'Perbaikan untuk pengujian transisi status.',
    ]);

    $assignedAssignment = $assignments[AssignmentStatus::Assigned->value];
    $acceptedAssignment = $assignments[AssignmentStatus::Accepted->value];

    $this->browse(function (Browser $browser) use (
        $technician,
        $assignments,
        $assignedAssignment,
        $acceptedAssignment,
    ): void {
        $browser->loginAs($technician)
            ->visit(route('maintenance.assignments.my-tasks.show', $assignedAssignment))
            ->assertPresent('@technician-task-accept')
            ->assertPresent('@technician-task-reject-open')
            ->assertMissing('@technician-task-start')
            ->assertMissing('@technician-task-complete')
            ->visit(route('maintenance.assignments.my-tasks.show', $acceptedAssignment))
            ->assertMissing('@technician-task-accept')
            ->assertMissing('@technician-task-reject-open')
            ->assertPresent('@technician-task-start')
            ->assertMissing('@technician-task-complete')
            ->visit(route('maintenance.assignments.my-tasks.show', $assignments[AssignmentStatus::InProgress->value]))
            ->assertMissing('@technician-task-accept')
            ->assertMissing('@technician-task-reject-open')
            ->assertMissing('@technician-task-start')
            ->assertPresent('@technician-task-complete')
            ->visit(route('maintenance.assignments.my-tasks.show', $assignments[AssignmentStatus::Completed->value]))
            ->assertMissing('@technician-task-accept')
            ->assertMissing('@technician-task-reject-open')
            ->assertMissing('@technician-task-start')
            ->assertMissing('@technician-task-complete');

        $progressUrl = json_encode(
            route('maintenance.assignments.my-tasks.progress', $assignedAssignment),
            JSON_THROW_ON_ERROR,
        );

        $browser->visit(route('maintenance.assignments.my-tasks.show', $assignedAssignment))
            ->waitForReload(function (Browser $browser) use ($progressUrl): void {
                $browser->script(
                    "const form = document.createElement('form');"
                    ."form.method = 'POST';"
                    ."form.action = {$progressUrl};"
                    .'const values = {'
                    ."_token: document.querySelector('meta[name=\"csrf-token\"]').content,"
                    ."_method: 'PATCH',"
                    ."status: '".AssignmentStatus::InProgress->value."'"
                    .'};'
                    .'for (const [name, value] of Object.entries(values)) {'
                    ."const input = document.createElement('input');"
                    .'input.name = name;'
                    .'input.value = value;'
                    .'form.append(input);'
                    .'}'
                    .'document.body.append(form);'
                    .'form.submit();'
                );
            })
            ->assertSee('Hanya penugasan berstatus diterima yang dapat dimulai.');

        $browser->visit(route('maintenance.assignments.my-tasks.show', $acceptedAssignment))
            ->waitForReload(function (Browser $browser): void {
                $browser->script(
                    "const form = document.querySelector('[dusk=\"technician-task-progress-form\"]');"
                    ."form.querySelector('input[name=\"status\"]').value = '".AssignmentStatus::Completed->value."';"
                    .'form.submit();'
                );
            })
            ->assertSee('Hanya penugasan berstatus dalam pengerjaan yang dapat diselesaikan.');
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $assignedAssignment->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);
    $this->assertDatabaseHas('assignments', [
        'id' => $acceptedAssignment->id,
        'status' => AssignmentStatus::Accepted->value,
    ]);
});

test('supervisor dan pengguna non teknisi tidak dapat memakai aksi teknisi', function () {
    $task = createTechnicianTaskDuskRecords();

    $responseUrl = json_encode(
        route('maintenance.assignments.my-tasks.respond', $task['assignment']),
        JSON_THROW_ON_ERROR,
    );

    $this->browse(function (Browser $browser) use ($task, $responseUrl): void {
        foreach ([$task['supervisor'], $task['reporter']] as $unauthorizedUser) {
            $browser->loginAs($unauthorizedUser)
                ->visit(route('maintenance.assignments.my-tasks.show', $task['assignment']))
                ->assertSee('Akses ditolak')
                ->visit(route('profile.edit'))
                ->waitForReload(function (Browser $browser) use ($responseUrl): void {
                    $browser->script(
                        "const form = document.createElement('form');"
                        ."form.method = 'POST';"
                        ."form.action = {$responseUrl};"
                        .'const values = {'
                        ."_token: document.querySelector('meta[name=\"csrf-token\"]').content,"
                        ."action: 'accept'"
                        .'};'
                        .'for (const [name, value] of Object.entries(values)) {'
                        ."const input = document.createElement('input');"
                        .'input.name = name;'
                        .'input.value = value;'
                        .'form.append(input);'
                        .'}'
                        .'document.body.append(form);'
                        .'form.submit();'
                    );
                })
                ->assertSee('Akses ditolak');
        }
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);
});
