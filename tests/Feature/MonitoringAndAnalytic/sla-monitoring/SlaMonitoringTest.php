<?php

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('redirects unauthenticated users to login', function (): void {
    $response = $this->get(route('monitoring-and-analytic.sla-monitoring.index'));

    $response->assertRedirect(route('login'));
});

it('forbids technicians from accessing sla monitoring', function (): void {
    $role = Role::factory()->create(['slug' => UserRole::Technician->value, 'name' => UserRole::Technician->label()]);
    $user = User::factory()->create(['role_id' => $role->id]);

    $response = $this->actingAs($user)->get(route('monitoring-and-analytic.sla-monitoring.index'));

    $response->assertForbidden();
});

it('renders the sla monitoring page for supervisors', function (): void {
    $role = Role::factory()->create(['slug' => UserRole::Supervisor->value, 'name' => UserRole::Supervisor->label()]);
    $user = User::factory()->create(['role_id' => $role->id]);

    $response = $this->withoutVite()
        ->actingAs($user)
        ->get(route('monitoring-and-analytic.sla-monitoring.index'));

    $response->assertOk()
        ->assertViewIs('pages.dashboard.monitoring-and-analytic.sla-monitoring.index')
        ->assertSee('Pemantauan SLA Penugasan')
        ->assertSee('Status SLA Penugasan Aktif')
        ->assertSee('Riwayat Pelanggaran SLA');
});
