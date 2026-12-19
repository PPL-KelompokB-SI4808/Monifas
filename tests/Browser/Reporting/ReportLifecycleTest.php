<?php

namespace Tests\Browser\Reporting;

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\DamageCategory;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ReportLifecycleTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * TC-RPT-01: Admin dapat membuka halaman daftar pelaporan kerusakan.
     */
    public function test_admin_can_open_report_list_page(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.reports.index'))
                ->assertSee('Pelaporan Kerusakan Fasilitas');
        });
    }

    /**
     * TC-RPT-02: Admin dapat melihat tombol untuk membuat laporan kerusakan.
     */
    public function test_admin_can_see_create_report_button(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.reports.index'))
                ->assertSeeLink('Laporkan Kerusakan')
                ->assertAttribute(
                    'a[href="' . route('reporting.reports.create') . '"]',
                    'href',
                    route('reporting.reports.create')
                );
        });
    }

    /**
     * TC-RPT-03: Admin dapat membuka halaman form laporan kerusakan.
     */
    public function test_admin_can_open_create_report_page(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.reports.create'))
                ->assertSee('Laporkan Kerusakan Fasilitas')
                ->assertSee('Kirim Laporan');
        });
    }

    /**
     * TC-RPT-04: Pengguna tanpa login diarahkan ke halaman login.
     */
    public function test_guest_is_redirected_to_login_from_report_list(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/login');

            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(route('reporting.reports.index'))
                ->assertPathIs('/login');
        });
    }

    /**
     * TC-RPT-05: Pengguna tanpa login diarahkan ke halaman login saat membuka form laporan.
     */
    public function test_guest_is_redirected_to_login_from_create_report_page(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/login');

            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(route('reporting.reports.create'))
                ->assertPathIs('/login');
        });
    }

    /**
     * TC-RPT-06: Admin berhasil mengirim laporan kerusakan.
     */
    public function test_admin_can_submit_new_damage_report(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $location = Location::factory()->create();

        $building = Building::factory()->create([
            'location_id' => $location->id,
        ]);

        $facilityCategory = FacilityCategory::factory()->create();

        $facility = Facility::factory()->create([
            'location_id' => $location->id,
            'building_id' => $building->id,
            'facility_category_id' => $facilityCategory->id,
        ]);

        $damageCategory = DamageCategory::factory()->create();

        $priority = ReportPriority::factory()->medium()->create();

        $title = 'Kerusakan AC Ruang Pengujian';

        $description = 'AC tidak dapat menyala dan menyebabkan ruangan menjadi panas.';

        $this->browse(function (Browser $browser) use (
            $admin,
            $location,
            $building,
            $facility,
            $damageCategory,
            $priority,
            $title,
            $description
        ): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.reports.create'))
                ->type('title', $title)
                ->select('location_id', (string) $location->id)
                ->select('building_id', (string) $building->id)
                ->select('facility_id', (string) $facility->id)
                ->select('damage_category_id', (string) $damageCategory->id)
                ->select('priority_id', (string) $priority->id)
                ->type('description', $description)
                ->press('Kirim Laporan')
                ->waitForText($title)
                ->assertSee($description);
        });

        $report = Report::query()
            ->where('title', $title)
            ->firstOrFail();

        $this->assertSame(
            $admin->id,
            $report->reporter_id
        );

        $this->assertSame(
            ReportStatus::Pending,
            $report->status
        );

        $this->assertMatchesRegularExpression(
            '/^MNF-\d{8}-\d{4}$/',
            $report->ticket_number
        );

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'title' => $title,
            'reporter_id' => $admin->id,
            'status' => ReportStatus::Pending->value,
        ]);
    }

    /**
     * TC-RPT-07: Sistem menolak laporan jika judul tidak diisi.
     */
    public function test_report_cannot_be_submitted_without_title(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $location = Location::factory()->create();

        $building = Building::factory()->create([
            'location_id' => $location->id,
        ]);

        $facilityCategory = FacilityCategory::factory()->create();

        $facility = Facility::factory()->create([
            'location_id' => $location->id,
            'building_id' => $building->id,
            'facility_category_id' => $facilityCategory->id,
        ]);

        $damageCategory = DamageCategory::factory()->create();

        $priority = ReportPriority::factory()->medium()->create();

        $this->browse(function (Browser $browser) use (
            $admin,
            $location,
            $building,
            $facility,
            $damageCategory,
            $priority
        ): void {
            $browser->loginAs($admin)
                ->visit(route('reporting.reports.create'))
                ->select('location_id', (string) $location->id)
                ->select('building_id', (string) $building->id)
                ->select('facility_id', (string) $facility->id)
                ->select('damage_category_id', (string) $damageCategory->id)
                ->select('priority_id', (string) $priority->id)
                ->type('description', 'Deskripsi pengujian validasi laporan.');

            // Menghapus validasi HTML agar request mencapai Laravel.
            $browser->script(
                "document.querySelector('#title').removeAttribute('required');"
            );

            $browser->press('Kirim Laporan')
                ->waitForText('Judul laporan wajib diisi.')
                ->assertPathIs(
                    parse_url(
                        route('reporting.reports.create'),
                        PHP_URL_PATH
                    )
                );
        });

        $this->assertDatabaseMissing('reports', [
            'title' => '',
        ]);

        $this->assertSame(
            0,
            Report::query()
                ->where('title', '')
                ->count()
        );
    }
}
