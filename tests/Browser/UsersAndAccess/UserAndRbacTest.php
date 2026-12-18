<?php

use App\Enums\UserRole;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

test('UAT-USR-01-01: valid login redirects each of the 5 roles to its respective dashboard', function () {
    $roleRoutes = [
        [UserRole::Admin, '/dashboard/monitoring-and-analytic/dashboard'],
        [UserRole::FacilityUser, '/dashboard/reporting/reports'],
        [UserRole::Technician, '/dashboard/repair/repairs'],
        [UserRole::Supervisor, '/dashboard/monitoring-and-analytic/dashboard'],
        [UserRole::Management, '/dashboard/monitoring-and-analytic/dashboard'],
    ];

    $usersWithPaths = array_map(function (array $entry): array {
        [$role, $expectedPath] = $entry;
        $user = User::factory()->withRole($role)->create([
            'password' => Hash::make('Password123!'),
            'is_active' => true,
        ]);

        return [$user, $expectedPath];
    }, $roleRoutes);

    $this->browse(function (Browser $browser) use ($usersWithPaths) {
        foreach ($usersWithPaths as [$user, $expectedPath]) {
            $browser->logout()
                ->visit('/login')
                ->type('#email', $user->email)
                ->type('#password', 'Password123!')
                ->click('@login-submit')
                ->waitForLocation($expectedPath)
                ->assertPathIs($expectedPath)
                ->assertAuthenticatedAs($user);

            // Clean up session via UI logout
            $browser->click('@user-menu-trigger')
                ->waitFor('@logout-button')
                ->click('@logout-button')
                ->waitForLocation('/')
                ->assertGuest();
        }
    });
});

test('UAT-USR-01-02: login with wrong password or unregistered email is rejected and session remains guest', function () {
    $user = User::factory()->withRole(UserRole::FacilityUser)->create([
        'email' => 'pelapor.valid@monifas.id',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $this->browse(function (Browser $browser) use ($user) {
        // Negative path: wrong password
        $browser->logout()
            ->visit('/login')
            ->type('#email', $user->email)
            ->type('#password', 'WrongPassword999!')
            ->click('@login-submit')
            ->waitForText('These credentials do not match our records.')
            ->assertPathIs('/login')
            ->assertGuest();

        // Negative path: unregistered email
        $browser->visit('/login')
            ->type('#email', 'tidak.terdaftar@monifas.id')
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForText('These credentials do not match our records.')
            ->assertPathIs('/login')
            ->assertGuest();
    });
});

test('UAT-USR-01-03: logout revokes session and direct access to protected URLs redirects to login', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $this->browse(function (Browser $browser) use ($admin) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->assertAuthenticatedAs($admin);

        // Logout via header dropdown
        $browser->click('@user-menu-trigger')
            ->waitFor('@logout-button')
            ->click('@logout-button')
            ->waitForLocation('/')
            ->assertGuest();

        // Attempt direct access to protected routes
        $browser->visit('/dashboard/users-and-access/users')
            ->waitForLocation('/login')
            ->assertPathIs('/login')
            ->assertGuest();

        $browser->visit('/dashboard')
            ->waitForLocation('/login')
            ->assertPathIs('/login')
            ->assertGuest();
    });
});

test('UAT-USR-01-04: facility_user cannot see account/master menus and is denied access to admin URLs', function () {
    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $this->browse(function (Browser $browser) use ($reporter) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $reporter->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/reporting/reports')
            ->assertAuthenticatedAs($reporter);

        // Sidebar must not render admin/master management menus
        $browser->assertMissing('@sidebar-link-users-and-access-users')
            ->assertMissing('@sidebar-link-users-and-access-roles')
            ->assertMissing('@sidebar-link-users-and-access-user-addresses')
            ->assertMissing('@sidebar-module-facility')
            ->assertMissing('@sidebar-module-location-and-category')
            ->assertMissing('@sidebar-module-maintenance');

        // Direct URL access to admin endpoints must be rejected (403)
        $browser->visit('/dashboard/users-and-access/users')
            ->assertSee('403');

        $browser->visit('/dashboard/users-and-access/roles')
            ->assertSee('403');

        $browser->visit('/dashboard/facility/buildings')
            ->assertSee('403');
    });
});

test('UAT-USR-01-05: admin can create user, reject duplicate email, change role, and reset password', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'email' => 'admin.uat@monifas.id',
        'password' => Hash::make('AdminPass123!'),
        'is_active' => true,
    ]);

    $facilityRole = Role::firstOrCreate(
        ['slug' => UserRole::FacilityUser->value],
        ['name' => UserRole::FacilityUser->label(), 'description' => 'Facility User role']
    );

    $technicianRole = Role::firstOrCreate(
        ['slug' => UserRole::Technician->value],
        ['name' => UserRole::Technician->label(), 'description' => 'Technician role']
    );

    $newEmail = 'budi.uat@monifas.id';

    $this->browse(function (Browser $browser) use ($admin, $facilityRole, $technicianRole, $newEmail) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard');

        // Go to Users index & Create page
        $browser->visit('/dashboard/users-and-access/users')
            ->click('@users-create-link')
            ->waitForLocation('/dashboard/users-and-access/users/create');

        // Negative path: duplicate email rejected
        $browser->type('#name', 'Duplikat Admin')
            ->type('#email', $admin->email)
            ->select('#role_id', (string) $facilityRole->id)
            ->type('#password', 'Password123!')
            ->type('#password_confirmation', 'Password123!')
            ->click('@user-form-submit')
            ->waitForText('The alamat email has already been taken.')
            ->assertPathIs('/dashboard/users-and-access/users/create');

        // Happy path: create new user with facility_user role
        $browser->clear('#name')
            ->type('#name', 'Budi Santoso')
            ->clear('#email')
            ->type('#email', $newEmail)
            ->select('#role_id', (string) $facilityRole->id)
            ->type('#password', 'OldPassword123!')
            ->type('#password_confirmation', 'OldPassword123!')
            ->click('@user-form-submit')
            ->waitForLocation('/dashboard/users-and-access/users')
            ->waitForText('Pengguna baru berhasil ditambahkan.')
            ->assertSee('Budi Santoso')
            ->assertSee($newEmail);

        $createdUser = User::where('email', $newEmail)->firstOrFail();
        expect($createdUser->role_id)->toBe($facilityRole->id);
        expect($createdUser->is_active)->toBeTrue();

        // Edit user role to technician
        $browser->click("@edit-user-{$createdUser->id}")
            ->waitForLocation("/dashboard/users-and-access/users/{$createdUser->id}/edit")
            ->select('#role_id', (string) $technicianRole->id)
            ->click('@user-form-submit')
            ->waitForLocation('/dashboard/users-and-access/users')
            ->waitForText('Data pengguna berhasil diperbarui.');

        $createdUser->refresh();
        expect($createdUser->role_id)->toBe($technicianRole->id);

        // Reset user password via modal
        $browser->click("@reset-password-trigger-{$createdUser->id}")
            ->waitFor("@reset-password-modal-{$createdUser->id}")
            ->type("@reset-password-input-{$createdUser->id}", 'NewPassword456!')
            ->type("@reset-password-confirmation-{$createdUser->id}", 'NewPassword456!')
            ->click("@reset-password-submit-{$createdUser->id}")
            ->waitForText('Kata sandi pengguna berhasil diatur ulang.');

        $createdUser->refresh();
        expect(Hash::check('NewPassword456!', $createdUser->password))->toBeTrue();
        expect(Hash::check('OldPassword123!', $createdUser->password))->toBeFalse();

        // Logout admin
        $browser->click('@user-menu-trigger')
            ->waitFor('@logout-button')
            ->click('@logout-button')
            ->waitForLocation('/')
            ->assertGuest();

        // Login with old password must fail
        $browser->visit('/login')
            ->type('#email', $newEmail)
            ->type('#password', 'OldPassword123!')
            ->click('@login-submit')
            ->waitForText('These credentials do not match our records.')
            ->assertPathIs('/login')
            ->assertGuest();

        // Login with new password must succeed and redirect to technician dashboard
        $browser->visit('/login')
            ->type('#email', $newEmail)
            ->type('#password', 'NewPassword456!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/repair/repairs')
            ->assertPathIs('/dashboard/repair/repairs')
            ->assertAuthenticatedAs($createdUser);
    });
});

test('UAT-USR-01-06: deactivating or soft-deleting user blocks login while preserving historical transaction data', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('AdminPass123!'),
        'is_active' => true,
    ]);

    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'name' => 'Pelapor Historis',
        'email' => 'historis@monifas.id',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $historicalReport = Report::factory()->create([
        'reporter_id' => $reporter->id,
        'title' => 'Kerusakan AC Ruang Server Lantai 2',
    ]);

    $this->browse(function (Browser $browser) use ($admin, $reporter, $historicalReport) {
        // 1. Admin deactivates the user
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/users-and-access/users')
            ->click("@toggle-active-user-{$reporter->id}")
            ->waitForText('Status aktif pengguna berhasil diubah.');

        $reporter->refresh();
        expect($reporter->is_active)->toBeFalse();

        // Logout admin
        $browser->click('@user-menu-trigger')
            ->waitFor('@logout-button')
            ->click('@logout-button')
            ->waitForLocation('/');

        // Deactivated user is blocked from accessing dashboard (403)
        $browser->visit('/login')
            ->type('#email', $reporter->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->assertSee('403');

        // Historical report remains intact in DB
        $this->assertDatabaseHas('reports', [
            'id' => $historicalReport->id,
            'reporter_id' => $reporter->id,
            'title' => 'Kerusakan AC Ruang Server Lantai 2',
        ]);

        // 2. Admin soft-deletes the user
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/users-and-access/users')
            ->click("@delete-user-{$reporter->id}")
            ->acceptDialog()
            ->waitForText('Pengguna berhasil dihapus.');

        $this->assertSoftDeleted('users', ['id' => $reporter->id]);

        // Logout admin
        $browser->click('@user-menu-trigger')
            ->waitFor('@logout-button')
            ->click('@logout-button')
            ->waitForLocation('/');

        // Soft-deleted user cannot log in
        $browser->visit('/login')
            ->type('#email', $reporter->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForText('These credentials do not match our records.')
            ->assertPathIs('/login')
            ->assertGuest();

        // Historical report still remains intact in DB
        $this->assertDatabaseHas('reports', [
            'id' => $historicalReport->id,
            'reporter_id' => $reporter->id,
            'title' => 'Kerusakan AC Ruang Server Lantai 2',
        ]);
    });
});
