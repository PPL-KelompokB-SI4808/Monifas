<?php

namespace Tests\Browser\Repair;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RepairCrudTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * TC-RPR-01: Admin dapat membuka halaman riwayat perbaikan.
     */
    public function test_admin_can_open_repair_history_page(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('repair.repairs.index'))
                ->assertSee('Riwayat Perbaikan');
        });
    }

    /**
     * TC-RPR-02: Halaman menampilkan pesan jika belum ada data perbaikan.
     */
    public function test_repair_history_displays_empty_state(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('repair.repairs.index'))
                ->assertSee('Belum ada data riwayat perbaikan.');
        });
    }
    /**
     * TC-RPR-03: Admin dapat melihat tombol Tambah Perbaikan.
     */
    public function test_admin_can_see_add_repair_button(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('repair.repairs.index'))
                ->assertSeeLink('Tambah Perbaikan')
                ->assertAttribute(
                    'a[href="' . route('repair.repairs.create') . '"]',
                    'href',
                    route('repair.repairs.create')
                );
        });
    }

 
    /**
     * TC-RPR-04: Admin dapat membuka halaman form tambah perbaikan.
     */
    public function test_admin_can_open_create_repair_page(): void
    {
        $admin = User::factory()
            ->withRole(UserRole::Admin)
            ->create();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit(route('repair.repairs.create'));
        });
    }

    /**
     * TC-RPR-05: Pengguna tanpa login diarahkan ke halaman login.
     */
    public function test_guest_is_redirected_to_login_from_repair_history(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('repair.repairs.index'))
                ->assertPathIs('/login');
        });
    }
}
