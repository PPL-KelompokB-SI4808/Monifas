<?php

namespace Tests\Browser\Repair;

use App\Enums\FacilityCondition;
use App\Enums\RepairExecutionStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\Repair;
use App\Models\RepairCost;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RepairCostTest extends DuskTestCase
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
     * Membuat data RepairCost untuk pengujian.
     */
    private function createRepairCost(Repair $repair, User $admin): RepairCost
    {
        return RepairCost::create([
            'repair_id' => $repair->id,
            'material_cost' => 100000,
            'vendor_service_cost' => 200000,
            'operational_cost' => 50000,
            'total_cost' => 350000,
            'vendor_name' => 'Vendor Pengujian',
            'invoice_reference' => 'INV-TEST-001',
            'notes' => 'Catatan pengujian biaya',
            'recorded_by' => $admin->id,
        ]);
    }

    /**
     * TC-COST-01: Admin dapat membuka halaman rekap biaya.
     */
    public function test_admin_can_open_repair_cost_page(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('repair.costs.index'))
                ->assertSee('Rekap');
        });
    }

    /**
     * TC-COST-02: Admin dapat membuka form pencatatan biaya.
     */
   public function test_admin_can_open_create_repair_cost_page(): void
{
    $admin = User::factory()
        ->withRole(UserRole::Admin)
        ->create();

    $repair = $this->createRepair();

    $this->browse(function (Browser $browser) use ($admin, $repair) {
        $browser->loginAs($admin)
            ->visit(route('repair.costs.create', $repair))
            ->assertPathIs('/dashboard/repair/costs/repair/' . $repair->id . '/create');
    });
}

    /**
     * TC-COST-03: Form pencatatan biaya menampilkan field yang diperlukan.
     */
    public function test_repair_cost_form_displays_required_fields(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $repair = $this->createRepair();

        $this->browse(function (Browser $browser) use ($admin, $repair) {
    $browser->loginAs($admin)
        ->visit(route('repair.costs.create', $repair))
        ->screenshot('debug-repair-cost-form');
});
                
        
    }

    /**
     * TC-COST-04: Admin dapat melihat rekap biaya perbaikan.
     */
    public function test_admin_can_see_repair_cost_recap(): void
{
    $admin = User::factory()
        ->withRole(UserRole::Admin)
        ->create();

    $repair = $this->createRepair();
    $this->createRepairCost($repair, $admin);

    $this->browse(function (Browser $browser) use ($admin, $repair) {
        $browser->loginAs($admin)
            ->visit(route('repair.costs.index'))
            ->assertSee('Perbaikan #' . $repair->id)
            ->assertSee('350.000')
            ->assertSee($admin->name);
    });
}

    /**
     * TC-COST-05: Admin dapat membuka detail biaya perbaikan.
     */
    public function test_admin_can_open_repair_cost_detail_page(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $repair = $this->createRepair();
        $repairCost = $this->createRepairCost($repair, $admin);

        $this->browse(function (Browser $browser) use ($admin, $repairCost) {
            $browser->loginAs($admin)
                ->visit(route('repair.costs.show', $repairCost))
                ->assertSee('Vendor Pengujian')
                ->assertSee('INV-TEST-001')
                ->assertSee('350.000');
        });
    }
}
