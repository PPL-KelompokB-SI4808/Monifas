<?php

namespace Tests\Browser\Reporting;

use App\Enums\UserRole;
use App\Models\Report;
use App\Models\ReportDiscussion;
use App\Models\ReportEvidence;
use App\Models\User;
use App\Services\Reporting\ReportEvidence\ReportEvidenceService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ReportEvidenceAndDiscussionTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * Menyimpan path file bukti yang perlu dibersihkan setelah test.
     */
    private array $uploadedEvidencePaths = [];

    protected function tearDown(): void
    {
        if (! empty($this->uploadedEvidencePaths)) {
            app(ReportEvidenceService::class)->deleteStoredFiles(
                $this->uploadedEvidencePaths
            );
        }

        parent::tearDown();
    }

    /**
     * Membuat user reporter untuk kebutuhan pengujian.
     */
    private function createReporter(): User
    {
        return User::factory()
            ->withRole(UserRole::FacilityUser)
            ->create();
    }

    /**
     * Membuat laporan milik reporter.
     */
    private function createReport(User $reporter): Report
    {
        return Report::factory()->create([
            'reporter_id' => $reporter->id,
        ]);
    }

    /**
     * Reporter dapat melihat bagian galeri bukti dan diskusi.
     */
    public function test_reporter_can_view_evidence_and_discussion_sections(): void
    {
        $reporter = $this->createReporter();
        $report = $this->createReport($reporter);

        $this->browse(function (Browser $browser) use ($reporter, $report): void {
            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.show', $report))
                ->assertSee($report->ticket_number)
                ->assertSee('GALERI BUKTI MEDIA')
                ->assertSee('UTAS DISKUSI')
                ->assertSee('Tambahkan Komentar / Tindak Lanjut');
        });
    }

    /**
     * Reporter dapat mengunggah bukti gambar beserta caption.
     */
    public function test_reporter_can_upload_image_evidence_with_caption(): void
    {
        $reporter = $this->createReporter();
        $report = $this->createReport($reporter);

        $fixture = __DIR__ . '/fixtures/evidence.png';
        $caption = 'Foto kondisi kerusakan';

        $this->browse(function (Browser $browser) use (
            $reporter,
            $report,
            $fixture,
            $caption
        ): void {
            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.show', $report))
                ->attach('input[type="file"][multiple]', $fixture)
                ->waitForText('evidence.png')
                ->type('#evidence_caption', $caption)
                ->click('button[x-show="pendingCount > 0"]')
                ->waitForReload()
                ->assertSee($caption);
        });

        $evidence = ReportEvidence::query()
            ->where('report_id', $report->id)
            ->where('uploaded_by', $reporter->id)
            ->first();

        $this->assertNotNull($evidence);
        $this->assertSame($caption, $evidence->caption);

        $this->uploadedEvidencePaths[] = $evidence->file_path;

        $this->assertTrue(
            Storage::disk(ReportEvidenceService::PRIVATE_DISK)
                ->exists($evidence->file_path)
        );
    }

    /**
     * Sistem menolak file dengan ekstensi yang tidak didukung.
     */
    public function test_unsupported_file_extension_is_rejected(): void
    {
        $reporter = $this->createReporter();
        $report = $this->createReport($reporter);

        $fixture = __DIR__ . '/fixtures/invalid.php';

        $this->browse(function (Browser $browser) use (
            $reporter,
            $report,
            $fixture
        ): void {
            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.show', $report))
                ->attach('input[type="file"][multiple]', $fixture)
                ->waitForText('Gagal')
                ->assertSee('Format tidak didukung');
        });

        $this->assertDatabaseMissing('report_evidences', [
            'report_id' => $report->id,
            'uploaded_by' => $reporter->id,
        ]);
    }

    /**
     * Sistem menolak gambar yang melebihi batas ukuran 5 MB.
     */
    public function test_oversized_image_is_rejected(): void
    {
        $reporter = $this->createReporter();
        $report = $this->createReport($reporter);

        $fixture = __DIR__ . '/fixtures/oversized.jpg';

        $this->browse(function (Browser $browser) use (
            $reporter,
            $report,
            $fixture
        ): void {
            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.show', $report))
                ->attach('input[type="file"][multiple]', $fixture)
                ->waitForText('Gagal')
                ->assertSee('Ukuran file melebihi batas maksimal 5 MB');
        });

        $this->assertDatabaseMissing('report_evidences', [
            'report_id' => $report->id,
            'uploaded_by' => $reporter->id,
        ]);
    }

    /**
     * Reporter dapat mengirim komentar atau catatan tindak lanjut.
     */
    public function test_reporter_can_send_follow_up_discussion(): void
    {
        $reporter = $this->createReporter();
        $report = $this->createReport($reporter);

        $message = 'Tindak lanjut sudah dilakukan oleh reporter.';

        $this->browse(function (Browser $browser) use (
            $reporter,
            $report,
            $message
        ): void {
            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.show', $report))
                ->type('#discussion_message', $message)
                ->check('form[action*="/discussions"] input[name="is_follow_up_note"]')
                ->click('form[action*="/discussions"] button[type="submit"]')
                ->waitForReload()
                ->assertSee($message)
                ->assertSee('Catatan Tindak Lanjut');
        });

        $this->assertDatabaseHas('report_discussions', [
            'report_id' => $report->id,
            'user_id' => $reporter->id,
            'message' => $message,
            'is_follow_up_note' => true,
        ]);
    }

    /**
     * Reporter dapat mengubah diskusi yang dibuatnya sendiri.
     */
    public function test_reporter_can_edit_own_discussion(): void
    {
        $reporter = $this->createReporter();
        $report = $this->createReport($reporter);

        $discussion = ReportDiscussion::query()->create([
            'report_id' => $report->id,
            'user_id' => $reporter->id,
            'message' => 'Pesan diskusi awal.',
            'is_follow_up_note' => false,
        ]);

        $updatedMessage = 'Pesan diskusi sudah diperbarui.';

        $this->browse(function (Browser $browser) use (
            $reporter,
            $report,
            $updatedMessage
        ): void {
            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.show', $report))
                ->waitForText('Pesan diskusi awal.');

            // Cari kartu diskusi berdasarkan isi pesan,
            // kemudian klik tombol Ubah di dalam kartu tersebut.
            $result = $browser->script("
                const message = Array.from(
                    document.querySelectorAll('.whitespace-pre-line')
                ).find(element =>
                    element.textContent.trim() === 'Pesan diskusi awal.'
                );

                if (!message) {
                    return false;
                }

                const card = message.closest('div[x-data]');

                if (!card) {
                    return false;
                }

                const editButton = Array.from(
                    card.querySelectorAll('button')
                ).find(button =>
                    button.textContent.trim() === 'Ubah'
                );

                if (!editButton) {
                    return false;
                }

                editButton.click();

                return true;
            ");

            $this->assertTrue(
                (bool) ($result[0] ?? false),
                'Tombol Ubah tidak ditemukan pada kartu diskusi milik reporter.'
            );

            $browser->waitFor('form[x-show="editing"] textarea[name="message"]')
                ->clear('form[x-show="editing"] textarea[name="message"]')
                ->type(
                    'form[x-show="editing"] textarea[name="message"]',
                    $updatedMessage
                )
                ->click('form[x-show="editing"] button[type="submit"]')
                ->waitForReload()
                ->assertSee($updatedMessage);
        });

        $this->assertDatabaseHas('report_discussions', [
            'id' => $discussion->id,
            'message' => $updatedMessage,
        ]);
    }
}
