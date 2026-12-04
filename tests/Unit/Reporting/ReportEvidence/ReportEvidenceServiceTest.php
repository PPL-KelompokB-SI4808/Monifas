<?php

use App\Enums\EvidenceMediaType;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Building;
use App\Models\DamageCategory;
use App\Models\Facility;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Notification;
use App\Models\Report;
use App\Models\ReportDiscussion;
use App\Models\ReportEvidence;
use App\Models\ReportPriority;
use App\Models\Role;
use App\Models\User;
use App\Services\Reporting\ReportEvidence\ReportEvidenceService;
use Illuminate\Auth\Access\AuthorizationException;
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

    $this->reporter = User::factory()->create(['role_id' => $facilityUserRole->id, 'is_active' => true]);
    $this->otherReporter = User::factory()->create(['role_id' => $facilityUserRole->id, 'is_active' => true]);
    $this->supervisor = User::factory()->create(['role_id' => $supervisorRole->id, 'is_active' => true]);
    $this->technician = User::factory()->create(['role_id' => $technicianRole->id, 'is_active' => true]);
    $this->unrelatedTechnician = User::factory()->create(['role_id' => $technicianRole->id, 'is_active' => true]);

    $this->officer = MaintenanceOfficer::factory()->create(['user_id' => $this->technician->id]);
    MaintenanceOfficer::factory()->create(['user_id' => $this->unrelatedTechnician->id]);

    $this->report = Report::factory()->create([
        'reporter_id' => $this->reporter->id,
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

    $this->service = app(ReportEvidenceService::class);
});

describe('Penyimpanan Private Disk & Penamaan Hashed (NF-RPT-03)', function () {
    test('menyimpan bukti foto ke private disk dengan nama file ter-hash', function () {
        $file = UploadedFile::fake()->image('kerusakan-plafon.jpg', 800, 600);

        $evidence = $this->service->storeEvidence(
            report: $this->report,
            file: $file,
            uploader: $this->reporter,
            caption: 'Plafon ruang kelas retak'
        );

        expect($evidence)->toBeInstanceOf(ReportEvidence::class)
            ->and($evidence->original_name)->toBe('kerusakan-plafon.jpg')
            ->and($evidence->media_type)->toBe(EvidenceMediaType::Image)
            ->and($evidence->caption)->toBe('Plafon ruang kelas retak')
            ->and($evidence->file_path)->toStartWith('report-evidences/'.$this->report->id.'/')
            ->and(basename($evidence->file_path))->not->toBe('kerusakan-plafon.jpg');

        Storage::disk(ReportEvidenceService::PRIVATE_DISK)->assertExists($evidence->file_path);
    });

    test('menghapus evidence turut membersihkan file fisik di private disk', function () {
        $file = UploadedFile::fake()->image('bukti-hapus.png');
        $evidence = $this->service->storeEvidence($this->report, $file, $this->reporter);

        $path = $evidence->file_path;
        Storage::disk(ReportEvidenceService::PRIVATE_DISK)->assertExists($path);

        $deleted = $this->service->deleteEvidence($evidence);

        expect($deleted)->toBeTrue();
        $this->assertDatabaseMissing('report_evidences', ['id' => $evidence->id]);
        Storage::disk(ReportEvidenceService::PRIVATE_DISK)->assertMissing($path);
    });
});

describe('Isolasi Akses & Streaming Terautentikasi', function () {
    test('pelapor, supervisor, dan teknisi terkait diizinkan mengakses bukti, sedangkan pihak luar ditolak', function () {
        $file = UploadedFile::fake()->image('bukti-isolasi.jpg');
        $evidence = $this->service->storeEvidence($this->report, $file, $this->reporter);

        expect($this->service->canAccessEvidence($this->reporter, $evidence))->toBeTrue()
            ->and($this->service->canAccessEvidence($this->supervisor, $evidence))->toBeTrue()
            ->and($this->service->canAccessEvidence($this->technician, $evidence))->toBeTrue()
            ->and($this->service->canAccessEvidence($this->otherReporter, $evidence))->toBeFalse()
            ->and($this->service->canAccessEvidence($this->unrelatedTechnician, $evidence))->toBeFalse();
    });

    test('streamEvidence melempar AuthorizationException bagi pengguna tanpa hak akses', function () {
        $file = UploadedFile::fake()->image('rahasia.jpg');
        $evidence = $this->service->storeEvidence($this->report, $file, $this->reporter);

        expect(fn () => $this->service->streamEvidence($evidence, $this->otherReporter))
            ->toThrow(AuthorizationException::class);
    });

    test('getPaginatedEvidences melakukan scoping data berdasarkan peran viewer', function () {
        $otherReport = Report::factory()->create([
            'reporter_id' => $this->otherReporter->id,
            'location_id' => $this->location->id,
            'building_id' => $this->building->id,
            'facility_id' => $this->facility->id,
            'damage_category_id' => $this->damageCategory->id,
            'priority_id' => $this->priority->id,
        ]);

        $ev1 = $this->service->storeEvidence($this->report, UploadedFile::fake()->image('a.jpg'), $this->reporter);
        $ev2 = $this->service->storeEvidence($otherReport, UploadedFile::fake()->image('b.jpg'), $this->otherReporter);

        $supervisorList = $this->service->getPaginatedEvidences([], 12, $this->supervisor);
        expect($supervisorList->total())->toBe(2);

        $reporterList = $this->service->getPaginatedEvidences([], 12, $this->reporter);
        expect($reporterList->total())->toBe(1)
            ->and($reporterList->first()->id)->toBe($ev1->id);

        $techList = $this->service->getPaginatedEvidences([], 12, $this->technician);
        expect($techList->total())->toBe(1)
            ->and($techList->first()->id)->toBe($ev1->id);

        $unrelatedTechList = $this->service->getPaginatedEvidences([], 12, $this->unrelatedTechnician);
        expect($unrelatedTechList->total())->toBe(0);
    });
});

describe('Manajemen Utas Diskusi Tiket (ReportDiscussion)', function () {
    test('supervisor mengirim catatan tindak lanjut dan memicu notifikasi ke pelapor', function () {
        $discussion = $this->service->storeDiscussion(
            report: $this->report,
            author: $this->supervisor,
            message: 'Teknisi segera meluncur ke lokasi.',
            isFollowUpNote: true,
        );

        expect($discussion)->toBeInstanceOf(ReportDiscussion::class)
            ->and($discussion->is_follow_up_note)->toBeTrue()
            ->and($discussion->message)->toBe('Teknisi segera meluncur ke lokasi.');

        $notification = Notification::where('user_id', $this->reporter->id)
            ->where('type', NotificationType::ReportStatusChanged)
            ->latest('id')
            ->first();

        expect($notification)->not->toBeNull()
            ->and($notification->title)->toBe('Catatan Tindak Lanjut Baru');
    });

    test('dapat memperbarui dan menghapus pesan diskusi', function () {
        $discussion = $this->service->storeDiscussion($this->report, $this->reporter, 'Pesan awal');

        $updated = $this->service->updateDiscussion($discussion, 'Pesan revisi', true);
        expect($updated->message)->toBe('Pesan revisi')
            ->and($updated->is_follow_up_note)->toBeTrue();

        $deleted = $this->service->deleteDiscussion($updated);
        expect($deleted)->toBeTrue();
        $this->assertDatabaseMissing('report_discussions', ['id' => $discussion->id]);
    });
});
