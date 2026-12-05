<?php

use App\Enums\EvidenceMediaType;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Building;
use App\Models\DamageCategory;
use App\Models\Facility;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use App\Models\ReportDiscussion;
use App\Models\ReportEvidence;
use App\Models\ReportPriority;
use App\Models\Role;
use App\Models\User;
use App\Services\Reporting\ReportEvidence\ReportEvidenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(ReportEvidenceService::PRIVATE_DISK);

    $this->location = Location::factory()->create();
    $this->building = Building::factory()->create(['location_id' => $this->location->id]);
    $this->priority = ReportPriority::factory()->emergency()->create();
    $this->damageCategory = DamageCategory::factory()->create();
    $this->facility = Facility::factory()->create([
        'location_id' => $this->location->id,
        'building_id' => $this->building->id,
        'room_id' => null,
    ]);

    $facilityUserRole = Role::firstOrCreate(['slug' => UserRole::FacilityUser->value], ['name' => 'Facility User']);
    $supervisorRole = Role::firstOrCreate(['slug' => UserRole::Supervisor->value], ['name' => 'Supervisor']);
    $technicianRole = Role::firstOrCreate(['slug' => UserRole::Technician->value], ['name' => 'Technician']);
    $adminRole = Role::firstOrCreate(['slug' => UserRole::Admin->value], ['name' => 'Administrator']);

    $this->reporter = User::factory()->create(['role_id' => $facilityUserRole->id, 'is_active' => true]);
    $this->otherReporter = User::factory()->create(['role_id' => $facilityUserRole->id, 'is_active' => true]);
    $this->supervisor = User::factory()->create(['role_id' => $supervisorRole->id, 'is_active' => true]);
    $this->technician = User::factory()->create(['role_id' => $technicianRole->id, 'is_active' => true]);
    $this->admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);

    $this->officer = MaintenanceOfficer::factory()->create(['user_id' => $this->technician->id]);

    $this->report = Report::factory()->create([
        'ticket_number' => 'MNF-20261204-0001',
        'reporter_id' => $this->reporter->id,
        'location_id' => $this->location->id,
        'building_id' => $this->building->id,
        'facility_id' => $this->facility->id,
        'damage_category_id' => $this->damageCategory->id,
        'priority_id' => $this->priority->id,
    ]);

    $this->otherReport = Report::factory()->create([
        'ticket_number' => 'MNF-20261204-0002',
        'reporter_id' => $this->otherReporter->id,
        'location_id' => $this->location->id,
        'building_id' => $this->building->id,
        'facility_id' => $this->facility->id,
        'damage_category_id' => $this->damageCategory->id,
        'priority_id' => $this->priority->id,
    ]);

    Assignment::factory()->create([
        'report_id' => $this->report->id,
        'officer_id' => $this->officer->id,
        'assigned_by' => $this->supervisor->id,
    ]);
});

// =========================================================
// Halaman Index Report Evidence Lintas Laporan
// =========================================================

describe('Halaman Index Report Evidence', function () {
    test('tamu tidak dapat mengakses halaman index evidence dan diarahkan ke login', function () {
        $this->get(route('reporting.report-evidence.index'))
            ->assertRedirect(route('login'));
    });

    test('supervisor dapat melihat seluruh evidence lintas laporan beserta pratinjau HTML5 dan link stream', function () {
        $service = app(ReportEvidenceService::class);
        $img = $service->storeEvidence($this->report, UploadedFile::fake()->image('foto-atap.jpg'), $this->reporter, 'Atap bocor');
        $vid = $service->storeEvidence(
            $this->otherReport,
            UploadedFile::fake()->create('video-pipa.mp4', 500, 'video/mp4'),
            $this->otherReporter,
            'Video kebocoran'
        );
        $aud = $service->storeEvidence(
            $this->report,
            UploadedFile::fake()->create('suara-mesin.mp3', 200, 'audio/mpeg'),
            $this->reporter,
            'Rekaman suara'
        );

        $this->withoutVite()
            ->actingAs($this->supervisor)
            ->get(route('reporting.report-evidence.index'))
            ->assertOk()
            ->assertViewIs('pages.dashboard.reporting.report-evidence.index')
            ->assertSee('foto-atap.jpg')
            ->assertSee('video-pipa.mp4')
            ->assertSee('suara-mesin.mp3')
            ->assertSee(route('reporting.report-evidence.stream', $img), false)
            ->assertSee(route('reporting.report-evidence.stream', $vid), false)
            ->assertSee(route('reporting.report-evidence.stream', $aud), false)
            ->assertSee('<video', false)
            ->assertSee('<audio', false);
    });

    test('pelapor hanya melihat evidence dari laporan miliknya sendiri', function () {
        $service = app(ReportEvidenceService::class);
        $service->storeEvidence($this->report, UploadedFile::fake()->image('milik-sendiri.jpg'), $this->reporter);
        $service->storeEvidence($this->otherReport, UploadedFile::fake()->image('milik-orang-lain.jpg'), $this->otherReporter);

        $this->withoutVite()
            ->actingAs($this->reporter)
            ->get(route('reporting.report-evidence.index'))
            ->assertOk()
            ->assertSee('milik-sendiri.jpg')
            ->assertDontSee('milik-orang-lain.jpg');
    });

    test('teknisi hanya melihat evidence dari laporan yang ditugaskan kepadanya', function () {
        $service = app(ReportEvidenceService::class);
        $service->storeEvidence($this->report, UploadedFile::fake()->image('tugas-saya.jpg'), $this->reporter);
        $service->storeEvidence($this->otherReport, UploadedFile::fake()->image('bukan-tugas-saya.jpg'), $this->otherReporter);

        $this->withoutVite()
            ->actingAs($this->technician)
            ->get(route('reporting.report-evidence.index'))
            ->assertOk()
            ->assertSee('tugas-saya.jpg')
            ->assertDontSee('bukan-tugas-saya.jpg');
    });

    test('halaman index mendukung filter tipe media dan pencarian tiket', function () {
        $service = app(ReportEvidenceService::class);
        $service->storeEvidence($this->report, UploadedFile::fake()->image('foto-filter.png'), $this->reporter);
        $service->storeEvidence(
            $this->otherReport,
            UploadedFile::fake()->create('rekaman-filter.mp3', 100, 'audio/mpeg'),
            $this->otherReporter
        );

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('reporting.report-evidence.index', ['media_type' => EvidenceMediaType::Audio->value]))
            ->assertOk()
            ->assertSee('rekaman-filter.mp3')
            ->assertDontSee('foto-filter.png');

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('reporting.report-evidence.index', ['search' => 'MNF-20261204-0001']))
            ->assertOk()
            ->assertSee('foto-filter.png')
            ->assertDontSee('rekaman-filter.mp3');
    });
});

// =========================================================
// Unggah, Streaming Terisolasi, & Keamanan File (NF-SEC-04)
// =========================================================

describe('Unggah & Streaming Bukti Media (NF-SEC-04 & NF-RPT-03)', function () {
    test('pelapor dapat mengunggah foto bukti ke private disk melalui halaman detail laporan', function () {
        $file = UploadedFile::fake()->image('bukti-kerusakan.webp', 640, 480);

        $response = $this->actingAs($this->reporter)
            ->post(route('reporting.report-evidence.store', $this->report), [
                'file' => $file,
                'caption' => 'Kondisi awal kerusakan',
            ]);

        $response->assertRedirect(route('reporting.reports.show', $this->report))
            ->assertSessionHas('success');

        $evidence = ReportEvidence::where('report_id', $this->report->id)->first();
        expect($evidence)->not->toBeNull()
            ->and($evidence->media_type)->toBe(EvidenceMediaType::Image)
            ->and($evidence->caption)->toBe('Kondisi awal kerusakan');

        Storage::disk(ReportEvidenceService::PRIVATE_DISK)->assertExists($evidence->file_path);
    });

    test('menolak unggahan file dengan tipe MIME berbahaya atau tidak diizinkan', function () {
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');

        $this->actingAs($this->reporter)
            ->post(route('reporting.report-evidence.store', $this->report), [
                'file' => $badFile,
            ])
            ->assertSessionHasErrors('file');

        expect(ReportEvidence::where('report_id', $this->report->id)->count())->toBe(0);
    });

    test('streaming evidence terisolasi hanya untuk pihak berhak dan ditolak untuk pihak luar (403)', function () {
        $service = app(ReportEvidenceService::class);
        $evidence = $service->storeEvidence($this->report, UploadedFile::fake()->image('privat.jpg'), $this->reporter);

        $this->actingAs($this->reporter)
            ->get(route('reporting.report-evidence.stream', $evidence))
            ->assertOk();

        $this->actingAs($this->supervisor)
            ->get(route('reporting.report-evidence.stream', $evidence))
            ->assertOk();

        $this->actingAs($this->technician)
            ->get(route('reporting.report-evidence.stream', $evidence))
            ->assertOk();

        $this->actingAs($this->otherReporter)
            ->get(route('reporting.report-evidence.stream', $evidence))
            ->assertForbidden();
    });

    test('halaman detail laporan menampilkan dropzone, galeri preview, dan utas diskusi', function () {
        $this->withoutVite()
            ->actingAs($this->reporter)
            ->get(route('reporting.reports.show', $this->report))
            ->assertOk()
            ->assertSee('Unggah Bukti Media Kerusakan')
            ->assertSee('Galeri Bukti Media')
            ->assertSee('Utas Diskusi');
    });
});

// =========================================================
// Utas Diskusi Tiket (ReportDiscussion)
// =========================================================

describe('Utas Diskusi Interaktif Tiket', function () {
    test('pelapor dan supervisor dapat mengirim, mengubah, dan menghapus pesan diskusi', function () {
        $this->actingAs($this->supervisor)
            ->post(route('reporting.report-discussions.store', $this->report), [
                'message' => 'Mohon pastikan area sudah disterilkan.',
                'is_follow_up_note' => '1',
            ])
            ->assertRedirect(route('reporting.reports.show', $this->report));

        $discussion = ReportDiscussion::where('report_id', $this->report->id)->first();
        expect($discussion)->not->toBeNull()
            ->and($discussion->is_follow_up_note)->toBeTrue();

        // Pelapor lain tidak bisa menghapus diskusi supervisor
        $this->actingAs($this->otherReporter)
            ->delete(route('reporting.report-discussions.destroy', $discussion))
            ->assertForbidden();

        // Penulis bisa mengubah pesan
        $this->actingAs($this->supervisor)
            ->put(route('reporting.report-discussions.update', $discussion), [
                'message' => 'Area sudah disterilkan oleh petugas.',
                'is_follow_up_note' => '1',
            ])
            ->assertRedirect(route('reporting.reports.show', $this->report));

        expect($discussion->fresh()->message)->toBe('Area sudah disterilkan oleh petugas.');

        // Penulis bisa menghapus pesan
        $this->actingAs($this->supervisor)
            ->delete(route('reporting.report-discussions.destroy', $discussion))
            ->assertRedirect(route('reporting.reports.show', $this->report));

        $this->assertDatabaseMissing('report_discussions', ['id' => $discussion->id]);
    });
});
