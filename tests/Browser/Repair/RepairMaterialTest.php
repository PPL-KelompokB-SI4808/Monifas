<?php

namespace Tests\Browser\Repair;

use App\Enums\FacilityCondition;
use App\Enums\RepairExecutionStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\Repair;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RepairMaterialTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * Membuat data Repair untuk pengujian.
     */
    private function createRepair(): Repair
    {
        $assignment = Assignment::factory()->assigned()->create();
        $facility = Facility::factory()->create();

        return Repair::create([
            'assignment_id' => $assignment->id,
            'report_id' => $assignment->report_id,
            'facility_id' => $facility->id,
            'officer_id' => $assignment->officer_id,
            'started_at' => now(),
            'technical_action' => 'Pemeriksaan fasilitas',
            'resulting_facility_condition' => FacilityCondition::Good,
            'status' => RepairExecutionStatus::InProgress,
        ]);
    }

    /**
     * TC-MAT-01: Admin dapat membuka halaman daftar material.
     */
    public function test_admin_can_open_material_page(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $repair = $this->createRepair();

        $this->browse(function (Browser $browser) use ($admin, $repair) {
            $browser->loginAs($admin)
                ->visit(route('repair.materials.index', $repair))
                ->assertSee('Material Perbaikan');
        });
    }

    /**
     * TC-MAT-02: Admin dapat melihat tombol Tambah Material.
     */
    public function test_admin_can_see_add_material_button(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $repair = $this->createRepair();

        $this->browse(function (Browser $browser) use ($admin, $repair) {
            $browser->loginAs($admin)
                ->visit(route('repair.materials.index', $repair))
                ->assertSee('Tambah Material');
        });
    }

    /**
     * TC-MAT-03: Admin dapat membuka form tambah material.
     */
    public function test_admin_can_open_create_material_page(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $repair = $this->createRepair();

        $this->browse(function (Browser $browser) use ($admin, $repair) {
            $browser->loginAs($admin)
                ->visit(route('repair.materials.create', $repair))
                ->assertSee('Tambah Material');
        });
    }

    /**
     * TC-MAT-04: Form tambah material menampilkan field input.
     */
    public function test_create_material_form_displays_required_fields(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $repair = $this->createRepair();

        $this->browse(function (Browser $browser) use ($admin, $repair) {
            $browser->loginAs($admin)
                ->visit(route('repair.materials.create', $repair))
                ->assertPresent('input[name="materials[0][material_name]"]')
                ->assertPresent('input[name="materials[0][material_type]"]')
                ->assertPresent('input[name="materials[0][unit]"]')
                ->assertPresent('input[name="materials[0][quantity]"]')
                ->assertPresent('input[name="materials[0][unit_price]"]');
        });
    }

    /**
     * TC-MAT-05: Sistem menolak jumlah material bernilai nol.
     */
    public function test_material_quantity_zero_is_rejected(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $repair = $this->createRepair();

        $this->browse(function (Browser $browser) use ($admin, $repair) {
            $browser->loginAs($admin)
                ->visit(route('repair.materials.create', $repair))
                ->type('input[name="materials[0][material_name]"]', 'Kabel LAN')
                ->type('input[name="materials[0][material_type]"]', 'Elektronik')
                ->type('input[name="materials[0][unit]"]', 'Meter')
                ->clear('input[name="materials[0][quantity]"]')
                ->type('input[name="materials[0][quantity]"]', '0')
                ->type('input[name="materials[0][unit_price]"]', '10000')
                ->press('Simpan Material')
                ->assertPathIs('/dashboard/repair/repairs/' . $repair->id . '/materials/create');
        });
    }
}
