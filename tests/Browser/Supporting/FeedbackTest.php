<?php

use App\Enums\RepairExecutionStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Feedback;
use App\Models\MaintenanceOfficer;
use App\Models\Repair;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

function createFeedbackTestUsers(): array
{
    $supervisorRole = Role::firstOrCreate(
        ['slug' => UserRole::Supervisor->value],
        ['name' => 'Supervisor', 'description' => 'Pengawas operasional']
    );

    $technicianRole = Role::firstOrCreate(
        ['slug' => UserRole::Technician->value],
        ['name' => 'Teknisi Lapangan', 'description' => 'Petugas pemeliharaan fisik']
    );

    $facilityUserRole = Role::firstOrCreate(
        ['slug' => UserRole::FacilityUser->value],
        ['name' => 'Pengguna Fasilitas', 'description' => 'Penghuni / Pelapor']
    );

    $supervisor = User::factory()->create([
        'name' => 'Supervisor Feedback',
        'email' => 'supervisor.fb@monifas.id',
        'role_id' => $supervisorRole->id,
        'is_active' => true,
    ]);

    $techUser = User::factory()->create([
        'name' => 'Teknisi Andi',
        'email' => 'teknisi.fb@monifas.id',
        'role_id' => $technicianRole->id,
        'is_active' => true,
    ]);

    $pelapor = User::factory()->create([
        'name' => 'Pelapor Budi',
        'email' => 'pelapor.fb@monifas.id',
        'role_id' => $facilityUserRole->id,
        'is_active' => true,
    ]);

    $otherPelapor = User::factory()->create([
        'name' => 'Pelapor Lain',
        'email' => 'other.fb@monifas.id',
        'role_id' => $facilityUserRole->id,
        'is_active' => true,
    ]);

    $officer = MaintenanceOfficer::factory()->create([
        'user_id' => $techUser->id,
        'is_active' => true,
    ]);

    return compact('supervisor', 'techUser', 'pelapor', 'otherPelapor', 'officer');
}

test('laporan belum selesai tidak membuka akses feedback dan menolak submit', function () {
    $users = createFeedbackTestUsers();

    $pendingReport = Report::factory()->create([
        'reporter_id' => $users['pelapor']->id,
        'status' => ReportStatus::Pending,
        'title' => 'Lampu Koridor Mati',
    ]);

    $inProgressReport = Report::factory()->create([
        'reporter_id' => $users['pelapor']->id,
        'status' => ReportStatus::InProgress,
        'title' => 'AC Ruang Rapat Bocor',
    ]);

    $this->browse(function (Browser $browser) use ($users) {
        $browser->loginAs($users['pelapor'])
            ->visit(route('supporting.feedback.create'))
            ->assertSee('Belum ada laporan berstatus Completed yang dapat diberikan ulasan saat ini.')
            ->assertMissing('@feedback-report-select');
    });

    // Penolakan backend saat mencoba POST langsung untuk laporan Pending / InProgress
    $this->withSession(['_token' => 'dusk-csrf'])
        ->actingAs($users['pelapor'])
        ->post(route('supporting.feedback.store'), [
            '_token' => 'dusk-csrf',
            'report_id' => $pendingReport->id,
            'rating' => 5,
            'comment' => 'Mencoba submit pada laporan pending.',
        ])
        ->assertForbidden();

    $this->withSession(['_token' => 'dusk-csrf'])
        ->actingAs($users['pelapor'])
        ->post(route('supporting.feedback.store'), [
            '_token' => 'dusk-csrf',
            'report_id' => $inProgressReport->id,
            'rating' => 4,
            'comment' => 'Mencoba submit pada laporan in progress.',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('feedbacks', [
        'report_id' => $pendingReport->id,
    ]);
});

test('pelapor dapat memberi rating bintang alpine dan komentar pada laporan completed serta ditolak jika duplikat atau rating di luar 1-5', function () {
    $users = createFeedbackTestUsers();

    $completedReport = Report::factory()->create([
        'reporter_id' => $users['pelapor']->id,
        'status' => ReportStatus::Completed,
        'title' => 'Perbaikan Pintu Utama',
    ]);

    // Penolakan backend untuk rating di luar rentang 1-5
    $this->withSession(['_token' => 'dusk-csrf'])
        ->actingAs($users['pelapor'])
        ->post(route('supporting.feedback.store'), [
            '_token' => 'dusk-csrf',
            'report_id' => $completedReport->id,
            'rating' => 6,
            'comment' => 'Rating tidak valid.',
        ])
        ->assertSessionHasErrors(['rating']);

    $this->withSession(['_token' => 'dusk-csrf'])
        ->actingAs($users['pelapor'])
        ->post(route('supporting.feedback.store'), [
            '_token' => 'dusk-csrf',
            'report_id' => $completedReport->id,
            'rating' => 0,
            'comment' => 'Rating nol tidak valid.',
        ])
        ->assertSessionHasErrors(['rating']);

    // Happy path: Pelapor klik bintang 4 (Alpine.js) dan kirim komentar
    $this->browse(function (Browser $browser) use ($users, $completedReport) {
        $browser->loginAs($users['pelapor'])
            ->visit(route('supporting.feedback.create', ['report_id' => $completedReport->id]))
            ->waitFor('@feedback-form')
            ->waitFor('@feedback-star-4')
            ->click('@feedback-star-4')
            ->assertSeeIn('@feedback-star-badge', '4 / 5')
            ->assertSeeIn('@feedback-star-label', '4 - Baik (Puas)')
            ->type('@feedback-comment', 'Pintu sudah diperbaiki dengan rapi dan cepat.')
            ->click('@feedback-submit')
            ->waitFor('@feedback-flash-success')
            ->assertSeeIn('@feedback-flash-success', 'Ulasan dan penilaian Anda berhasil dikirim.')
            ->assertSee('(4 dari 5 Bintang)')
            ->assertSeeIn('@feedback-show-comment', 'Pintu sudah diperbaiki dengan rapi dan cepat.');

        // Uji duplikasi: membuka /create?report_id=... lagi akan diarahkan ke halaman show
        $browser->visit(route('supporting.feedback.create', ['report_id' => $completedReport->id]))
            ->waitFor('@feedback-show-comment')
            ->assertPathContains('/dashboard/supporting/feedback/');
    });

    $this->assertDatabaseHas('feedbacks', [
        'report_id' => $completedReport->id,
        'user_id' => $users['pelapor']->id,
        'rating' => 4,
        'comment' => 'Pintu sudah diperbaiki dengan rapi dan cepat.',
    ]);

    // Penolakan duplikasi di backend
    $this->withSession(['_token' => 'dusk-csrf'])
        ->actingAs($users['pelapor'])
        ->post(route('supporting.feedback.store'), [
            '_token' => 'dusk-csrf',
            'report_id' => $completedReport->id,
            'rating' => 5,
            'comment' => 'Duplikat ulasan.',
        ])
        ->assertSessionHasErrors(['report_id']);
});

test('pelapor dapat mengedit dan menghapus feedback sebelum ditanggapi', function () {
    $users = createFeedbackTestUsers();

    $report = Report::factory()->create([
        'reporter_id' => $users['pelapor']->id,
        'status' => ReportStatus::Completed,
    ]);

    $feedback = Feedback::factory()
        ->forReport($report)
        ->byUser($users['pelapor'])
        ->withRating(3)
        ->create([
            'comment' => 'Komentar awal sebelum diedit.',
        ]);

    $this->browse(function (Browser $browser) use ($users, $feedback) {
        // Edit feedback
        $browser->loginAs($users['pelapor'])
            ->visit(route('supporting.feedback.show', $feedback))
            ->waitFor('@feedback-show-edit')
            ->click('@feedback-show-edit')
            ->waitFor('@feedback-edit-form')
            ->click('@feedback-star-5')
            ->assertSeeIn('@feedback-star-badge', '5 / 5')
            ->clear('@feedback-comment')
            ->type('@feedback-comment', 'Komentar setelah diperbarui menjadi sangat puas.')
            ->click('@feedback-submit')
            ->waitFor('@feedback-flash-success')
            ->assertSeeIn('@feedback-flash-success', 'Ulasan berhasil diperbarui.')
            ->assertSee('(5 dari 5 Bintang)')
            ->assertSeeIn('@feedback-show-comment', 'Komentar setelah diperbarui menjadi sangat puas.');

        // Hapus feedback
        $browser->click('@feedback-show-delete')
            ->waitForDialog()
            ->acceptDialog()
            ->waitFor('@feedback-flash-success')
            ->assertSeeIn('@feedback-flash-success', 'Ulasan berhasil dihapus.');
    });

    $this->assertDatabaseMissing('feedbacks', [
        'id' => $feedback->id,
    ]);
});

test('supervisor mengirim tanggapan resmi lalu feedback terkunci bagi pelapor', function () {
    $users = createFeedbackTestUsers();

    $report = Report::factory()->create([
        'reporter_id' => $users['pelapor']->id,
        'status' => ReportStatus::Completed,
    ]);

    $feedback = Feedback::factory()
        ->forReport($report)
        ->byUser($users['pelapor'])
        ->withRating(4)
        ->create([
            'comment' => 'Perbaikan baik, mohon ditingkatkan kebersihan area.',
        ]);

    $this->browse(function (Browser $browser) use ($users, $feedback) {
        // Supervisor mengirim tanggapan resmi
        $browser->loginAs($users['supervisor'])
            ->visit(route('supporting.feedback.show', $feedback))
            ->waitFor('@feedback-respond-textarea')
            ->type('@feedback-respond-textarea', 'Terima kasih atas masukannya, tim kebersihan sudah kami koordinasikan.')
            ->click('@feedback-respond-submit')
            ->waitFor('@feedback-flash-success')
            ->assertSeeIn('@feedback-flash-success', 'Tanggapan resmi berhasil disimpan.')
            ->assertSeeIn('@feedback-show-status', 'Terkunci (Sudah Ditanggapi)')
            ->assertSeeIn('@feedback-show-admin-response', 'Terima kasih atas masukannya, tim kebersihan sudah kami koordinasikan.');

        // Pelapor melihat tanggapan dan tombol Edit/Hapus hilang
        $browser->loginAs($users['pelapor'])
            ->visit(route('supporting.feedback.show', $feedback))
            ->waitFor('@feedback-show-admin-response')
            ->assertSeeIn('@feedback-show-admin-response', 'Terima kasih atas masukannya, tim kebersihan sudah kami koordinasikan.')
            ->assertSeeIn('@feedback-show-status', 'Terkunci (Sudah Ditanggapi)')
            ->assertMissing('@feedback-show-edit')
            ->assertMissing('@feedback-show-delete');
    });

    $this->assertDatabaseHas('feedbacks', [
        'id' => $feedback->id,
        'admin_response' => 'Terima kasih atas masukannya, tim kebersihan sudah kami koordinasikan.',
        'responded_by' => $users['supervisor']->id,
    ]);

    // Backend menolak edit & delete setelah feedback terkunci
    $this->withSession(['_token' => 'dusk-csrf'])
        ->actingAs($users['pelapor'])
        ->put(route('supporting.feedback.update', $feedback), [
            '_token' => 'dusk-csrf',
            'rating' => 1,
            'comment' => 'Mencoba ubah setelah terkunci.',
        ])
        ->assertForbidden();

    $this->withSession(['_token' => 'dusk-csrf'])
        ->actingAs($users['pelapor'])
        ->delete(route('supporting.feedback.destroy', $feedback), [
            '_token' => 'dusk-csrf',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('feedbacks', [
        'id' => $feedback->id,
    ]);
});

test('supervisor dapat memfilter daftar feedback dan memverifikasi tautan tiket repair serta nama pelapor', function () {
    $users = createFeedbackTestUsers();

    $categoryAc = FacilityCategory::factory()->create(['name' => 'Pendingin Udara', 'is_active' => true]);
    $categoryListrik = FacilityCategory::factory()->create(['name' => 'Kelistrikan', 'is_active' => true]);

    $facilityAc = Facility::factory()->create([
        'name' => 'AC Split Ruang Dosen',
        'facility_category_id' => $categoryAc->id,
    ]);
    $facilityListrik = Facility::factory()->create([
        'name' => 'Panel Listrik Lantai 2',
        'facility_category_id' => $categoryListrik->id,
    ]);

    $reportAc = Report::factory()->create([
        'reporter_id' => $users['pelapor']->id,
        'facility_id' => $facilityAc->id,
        'status' => ReportStatus::Completed,
        'ticket_number' => 'TKT-AC-001',
        'title' => 'AC Tidak Dingin',
    ]);

    $assignmentAc = Assignment::factory()->create([
        'report_id' => $reportAc->id,
        'officer_id' => $users['officer']->id,
        'assigned_by' => $users['supervisor']->id,
    ]);

    $repairAc = Repair::create([
        'report_id' => $reportAc->id,
        'assignment_id' => $assignmentAc->id,
        'facility_id' => $facilityAc->id,
        'officer_id' => $users['officer']->id,
        'technical_action' => 'Pembersihan filter dan pengisian freon AC',
        'started_at' => now()->subHours(2),
        'completed_at' => now()->subHour(),
        'execution_status' => RepairExecutionStatus::Completed,
    ]);

    $feedbackAc = Feedback::factory()
        ->forReport($reportAc)
        ->forRepair($repairAc)
        ->byUser($users['pelapor'])
        ->withRating(5)
        ->create([
            'comment' => 'AC kembali dingin sempurna.',
        ]);

    $reportListrik = Report::factory()->create([
        'reporter_id' => $users['otherPelapor']->id,
        'facility_id' => $facilityListrik->id,
        'status' => ReportStatus::Completed,
        'ticket_number' => 'TKT-EL-002',
        'title' => 'Lampu Berkedip',
    ]);

    $feedbackListrik = Feedback::factory()
        ->forReport($reportListrik)
        ->byUser($users['otherPelapor'])
        ->withRating(2)
        ->create([
            'comment' => 'Lampu masih agak redup.',
        ]);

    $this->browse(function (Browser $browser) use ($users, $categoryAc, $feedbackAc, $feedbackListrik) {
        $browser->loginAs($users['supervisor'])
            ->visit(route('supporting.feedback.index'))
            ->waitFor("@feedback-card-{$feedbackAc->id}")
            ->assertPresent("@feedback-card-{$feedbackListrik->id}")
            // Filter berdasarkan skor bintang (5), kategori (Pendingin Udara), dan teknisi
            ->select('@feedback-filter-rating', '5')
            ->select('@feedback-filter-category', (string) $categoryAc->id)
            ->select('@feedback-filter-officer', (string) $users['officer']->id)
            ->click('@feedback-filter-submit')
            ->waitFor("@feedback-card-{$feedbackAc->id}")
            ->assertMissing("@feedback-card-{$feedbackListrik->id}")
            ->assertSee('TKT-AC-001')
            ->assertSee('Pelapor Budi')
            ->assertSee('Teknisi Andi')
            // Buka detail dan verifikasi tautan ke tiket laporan, data repair, dan nama pelapor
            ->click("@feedback-card-show-{$feedbackAc->id}")
            ->waitFor('@feedback-show-ticket-link')
            ->assertSeeIn('@feedback-show-ticket-link', '#TKT-AC-001')
            ->assertSee('Pelapor Budi')
            ->assertSee('Teknisi Andi')
            ->assertSee('AC Split Ruang Dosen');
    });
});
