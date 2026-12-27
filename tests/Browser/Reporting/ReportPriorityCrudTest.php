<?php

namespace Tests\Browser\Reporting;

use App\Enums\PriorityLevel;
use App\Enums\UserRole;
use App\Models\ReportPriority;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ReportPriorityCrudTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * TC-RPT-02-01: Admin dapat melihat master prioritas dan matriks SLA.
     */
    public function test_admin_can_open_priority_list_and_sla_matrix(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        ReportPriority::factory()->emergency()->create();

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.report-priorities.index'))
                ->assertSee('Master Prioritas & SLA Laporan')
                ->assertSee('Ringkasan Matriks SLA Sesuai Tingkat Urgensi')
                ->assertSee('Darurat');
        });
    }

    /**
     * TC-RPT-02-02: Admin dapat menambahkan prioritas beserta SLA.
     */
    public function test_admin_can_create_new_report_priority(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $name = 'Prioritas Pengujian Dusk';

        $this->browse(function (Browser $browser) use ($admin, $name): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.report-priorities.create'))
                ->assertSee('Tambah Prioritas Baru')
                ->type('#name', $name)
                ->select('#level', PriorityLevel::Emergency->value)
                ->type('#sla_response_hours', '2')
                ->type('#sla_resolution_hours', '6')
                ->select('#badge_variant', 'danger')
                ->type('#sort_order', '1')
                ->type('#description', 'Prioritas untuk pengujian browser.')
                ->check('#is_active')
                ->press('Simpan Prioritas')
                ->waitForText($name)
                ->assertSee('Master Prioritas & SLA Laporan');
        });

        $this->assertDatabaseHas('report_priorities', [
            'name' => $name,
            'level' => PriorityLevel::Emergency->value,
            'sla_response_hours' => 2,
            'sla_resolution_hours' => 6,
        ]);
    }

    /**
     * TC-RPT-02-03: Admin dapat mengubah konfigurasi prioritas dan SLA.
     */
    public function test_admin_can_update_report_priority_and_sla(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $priority = ReportPriority::factory()->medium()->create([
            'name' => 'Prioritas Sedang Lama',
        ]);

        $newName = 'Prioritas Sedang Diperbarui';

        $this->browse(function (Browser $browser) use (
            $admin,
            $priority,
            $newName
        ): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.report-priorities.edit', $priority))
                ->assertSee('Ubah Data Prioritas')
                ->type('#name', $newName)
                ->select('#level', PriorityLevel::Medium->value)
                ->type('#sla_response_hours', '8')
                ->type('#sla_resolution_hours', '24')
                ->select('#badge_variant', 'info')
                ->type('#sort_order', '3')
                ->type('#description', 'Deskripsi hasil pembaruan.')
                ->press('Simpan Perubahan')
                ->waitForText($newName)
                ->assertSee($newName);
        });

        $this->assertDatabaseHas('report_priorities', [
            'id' => $priority->id,
            'name' => $newName,
            'sla_response_hours' => 8,
            'sla_resolution_hours' => 24,
        ]);
    }

    /**
     * TC-RPT-02-04: Admin dapat melihat detail prioritas.
     */
    public function test_admin_can_open_priority_detail(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $priority = ReportPriority::factory()->high()->create();

        $this->browse(function (Browser $browser) use ($admin, $priority): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.report-priorities.index'))
                ->click('a[title="Lihat Detail Prioritas"]')
                ->waitForText($priority->name)
                ->assertSee('Batas Waktu Service Level Agreement (SLA)');
        });
    }

    /**
     * TC-RPT-02-05: Admin dapat mengubah status aktif prioritas.
     */
    public function test_admin_can_toggle_priority_active_status(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $priority = ReportPriority::factory()->high()->create([
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.report-priorities.index'))
                ->click('button[title="Klik untuk mengubah status aktif"]')
                ->waitForText('Nonaktif');
        });

        $this->assertDatabaseHas('report_priorities', [
            'id' => $priority->id,
            'is_active' => false,
        ]);
    }

    /**
     * TC-RPT-02-06: Admin dapat menyelaraskan urutan urgensi.
     */
    public function test_admin_can_sync_priority_urgency_order(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $low = ReportPriority::factory()->low()->create([
            'sort_order' => 1,
        ]);

        $emergency = ReportPriority::factory()->emergency()->create([
            'sort_order' => 4,
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.report-priorities.index'))
                ->press('Selaraskan Urutan')
                ->waitForText('Urutan prioritas laporan berhasil diselaraskan otomatis');
        });

        $this->assertSame(4, $low->fresh()->sort_order);
        $this->assertSame(1, $emergency->fresh()->sort_order);
    }

    /**
     * TC-RPT-02-07: Admin dapat mencari dan memfilter prioritas.
     */
    public function test_admin_can_search_and_filter_priorities(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        ReportPriority::factory()->emergency()->create([
            'name' => 'Darurat Pengujian Listrik',
        ]);

        ReportPriority::factory()->low()->create([
            'name' => 'Perawatan Berkala',
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            // Menguji pencarian berdasarkan nama prioritas.
            $browser->loginAs($admin)
                ->visit(route('reporting.report-priorities.index'))
                ->type('input[name="search"]', 'Pengujian Listrik')
                ->click('button[title="Terapkan Filter"]')
                ->assertSeeIn('table', 'Darurat Pengujian Listrik')
                ->assertDontSeeIn('table', 'Perawatan Berkala');

            // Menguji filter berdasarkan tingkat prioritas.
            $browser->visit(route('reporting.report-priorities.index'))
                ->select('select[name="level"]', PriorityLevel::Low->value)
                ->click('button[title="Terapkan Filter"]')
                ->assertSeeIn('table', 'Perawatan Berkala')
                ->assertDontSeeIn('table', 'Darurat Pengujian Listrik');
        });
    }
}
