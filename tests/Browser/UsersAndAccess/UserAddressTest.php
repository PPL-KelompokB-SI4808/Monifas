<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

test('UAT-USR-02-01: admin can create work building address with contact and postal code for reporter', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('AdminPass123!'),
        'is_active' => true,
    ]);

    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'name' => 'Pelapor Satu',
        'email' => 'pelapor.satu@monifas.id',
        'is_active' => true,
    ]);

    $this->browse(function (Browser $browser) use ($admin, $reporter) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/users-and-access/user-addresses')
            ->click('@user-addresses-create-link')
            ->waitForLocation('/dashboard/users-and-access/user-addresses/create')
            ->select('#user_id', (string) $reporter->id)
            ->type('#label', 'Gedung Kerja Utama')
            ->type('#building_or_unit', 'Gedung Rektorat Lt. 2')
            ->type('#address_detail', 'Jl. Telekomunikasi No. 1, Terusan Buahbatu')
            ->type('#contact_phone', '081234567890')
            ->type('#postal_code', '40257')
            ->check('#is_primary')
            ->click('@address-form-submit')
            ->waitForLocation('/dashboard/users-and-access/user-addresses')
            ->waitForText('Alamat pengguna berhasil ditambahkan.')
            ->assertSee('Gedung Kerja Utama')
            ->assertSee('Gedung Rektorat Lt. 2')
            ->assertSee('081234567890')
            ->assertSee('Kode Pos: 40257');

        $created = UserAddress::where('user_id', $reporter->id)
            ->where('label', 'Gedung Kerja Utama')
            ->firstOrFail();

        $browser->assertPresent("@address-primary-badge-{$created->id}");

        $this->assertDatabaseHas('user_addresses', [
            'id' => $created->id,
            'user_id' => $reporter->id,
            'label' => 'Gedung Kerja Utama',
            'building_or_unit' => 'Gedung Rektorat Lt. 2',
            'contact_phone' => '081234567890',
            'postal_code' => '40257',
            'is_primary' => true,
        ]);
    });
});

test('UAT-USR-02-02: adding a second primary address moves the primary badge and keeps exactly one primary row in DB', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('AdminPass123!'),
        'is_active' => true,
    ]);

    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'name' => 'Pelapor Dua',
        'email' => 'pelapor.dua@monifas.id',
        'is_active' => true,
    ]);

    $firstAddress = UserAddress::factory()->primary()->create([
        'user_id' => $reporter->id,
        'label' => 'Alamat Pertama',
        'building_or_unit' => 'Gedung A Lt. 1',
    ]);

    $this->browse(function (Browser $browser) use ($admin, $reporter, $firstAddress) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/users-and-access/user-addresses/create')
            ->select('#user_id', (string) $reporter->id)
            ->type('#label', 'Alamat Kedua Utama')
            ->type('#building_or_unit', 'Gedung B Lt. 3')
            ->type('#address_detail', 'Jl. Kampus Timur No. 10')
            ->type('#contact_phone', '081398765432')
            ->type('#postal_code', '40258')
            ->check('#is_primary')
            ->click('@address-form-submit')
            ->waitForLocation('/dashboard/users-and-access/user-addresses')
            ->waitForText('Alamat pengguna berhasil ditambahkan.');

        $secondAddress = UserAddress::where('user_id', $reporter->id)
            ->where('label', 'Alamat Kedua Utama')
            ->firstOrFail();

        $browser->assertPresent("@address-primary-badge-{$secondAddress->id}")
            ->assertMissing("@address-primary-badge-{$firstAddress->id}");

        $firstAddress->refresh();
        $secondAddress->refresh();

        expect($firstAddress->is_primary)->toBeFalse();
        expect($secondAddress->is_primary)->toBeTrue();
        expect(
            UserAddress::where('user_id', $reporter->id)->where('is_primary', true)->count()
        )->toBe(1);
    });
});

test('UAT-USR-02-03: data isolation prevents reporter A from viewing or accessing reporter B addresses', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('AdminPass123!'),
        'is_active' => true,
    ]);

    $reporterA = User::factory()->withRole(UserRole::FacilityUser)->create([
        'name' => 'Pelapor A',
        'email' => 'pelapor.a@monifas.id',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $reporterB = User::factory()->withRole(UserRole::FacilityUser)->create([
        'name' => 'Pelapor B',
        'email' => 'pelapor.b@monifas.id',
        'is_active' => true,
    ]);

    $addressA = UserAddress::factory()->primary()->create([
        'user_id' => $reporterA->id,
        'label' => 'Unit Kerja Pelapor A',
    ]);

    $addressB = UserAddress::factory()->primary()->create([
        'user_id' => $reporterB->id,
        'label' => 'Unit Rahasia Pelapor B',
    ]);

    $this->browse(function (Browser $browser) use ($admin, $reporterA, $addressA, $addressB) {
        // 1. Admin filters by reporter A: reporter B's address must not appear
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/users-and-access/user-addresses')
            ->select('@user-addresses-filter-user', (string) $reporterA->id)
            ->click('@user-addresses-filter-submit')
            ->waitFor("@address-card-{$addressA->id}")
            ->assertSee('Unit Kerja Pelapor A')
            ->assertDontSee('Unit Rahasia Pelapor B')
            ->assertMissing("@address-card-{$addressB->id}");

        // Logout admin
        $browser->click('@user-menu-trigger')
            ->waitFor('@logout-button')
            ->click('@logout-button')
            ->waitForLocation('/')
            ->assertGuest();

        // 2. Reporter A logs in and is blocked (403) from user-addresses index & reporter B's edit URL
        $browser->visit('/login')
            ->type('#email', $reporterA->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/reporting/reports')
            ->assertAuthenticatedAs($reporterA);

        $browser->visit('/dashboard/users-and-access/user-addresses')
            ->assertSee('403')
            ->assertDontSee('Unit Rahasia Pelapor B');

        $browser->visit("/dashboard/users-and-access/user-addresses/{$addressB->id}/edit")
            ->assertSee('403');
    });
});

test('UAT-USR-02-04: address details can be updated and deleted with UI and DB synchronization', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('AdminPass123!'),
        'is_active' => true,
    ]);

    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'name' => 'Pelapor Edit Hapus',
        'is_active' => true,
    ]);

    $address = UserAddress::factory()->create([
        'user_id' => $reporter->id,
        'label' => 'Kantor Lama',
        'building_or_unit' => 'Gedung Lama Lt. 1',
        'address_detail' => 'Jl. Lama No. 1',
        'contact_phone' => '081111111111',
        'postal_code' => '11111',
        'is_primary' => false,
    ]);

    $this->browse(function (Browser $browser) use ($admin, $reporter, $address) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/users-and-access/user-addresses')
            ->click("@edit-address-{$address->id}")
            ->waitForLocation("/dashboard/users-and-access/user-addresses/{$address->id}/edit")
            ->clear('#label')
            ->type('#label', 'Kantor Baru Diperbarui')
            ->clear('#building_or_unit')
            ->type('#building_or_unit', 'Gedung Baru Lt. 4')
            ->clear('#address_detail')
            ->type('#address_detail', 'Jl. Baru No. 99')
            ->clear('#contact_phone')
            ->type('#contact_phone', '082222222222')
            ->clear('#postal_code')
            ->type('#postal_code', '40299')
            ->check('#is_primary')
            ->click('@address-form-submit')
            ->waitForLocation('/dashboard/users-and-access/user-addresses')
            ->waitForText('Alamat pengguna berhasil diperbarui.')
            ->assertSee('Kantor Baru Diperbarui')
            ->assertSee('Gedung Baru Lt. 4')
            ->assertPresent("@address-primary-badge-{$address->id}");

        $this->assertDatabaseHas('user_addresses', [
            'id' => $address->id,
            'user_id' => $reporter->id,
            'label' => 'Kantor Baru Diperbarui',
            'building_or_unit' => 'Gedung Baru Lt. 4',
            'address_detail' => 'Jl. Baru No. 99',
            'contact_phone' => '082222222222',
            'postal_code' => '40299',
            'is_primary' => true,
        ]);

        // Delete address
        $browser->click("@delete-address-{$address->id}")
            ->acceptDialog()
            ->waitForText('Alamat pengguna berhasil dihapus.')
            ->assertMissing("@address-card-{$address->id}");

        $this->assertDatabaseMissing('user_addresses', [
            'id' => $address->id,
        ]);
    });
});

test('UAT-USR-02-05: admin address management rejects empty required fields and invalid postal code', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create([
        'password' => Hash::make('AdminPass123!'),
        'is_active' => true,
    ]);

    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'name' => 'Pelapor Validasi',
        'is_active' => true,
    ]);

    $this->browse(function (Browser $browser) use ($admin, $reporter) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $admin->email)
            ->type('#password', 'AdminPass123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/monitoring-and-analytic/dashboard')
            ->visit('/dashboard/users-and-access/user-addresses/create');

        // Bypass native HTML5 constraint validation to verify server-side Form Request rules
        $browser->script([
            "document.querySelector('#label').removeAttribute('required');",
            "document.querySelector('#address_detail').removeAttribute('required');",
            "document.querySelector('#postal_code').removeAttribute('pattern');",
        ]);

        $browser->select('#user_id', (string) $reporter->id)
            ->clear('#label')
            ->clear('#address_detail')
            ->type('#postal_code', '123')
            ->click('@address-form-submit')
            ->waitForText('The label alamat field is required.')
            ->assertSee('The detail alamat field is required.')
            ->assertSee('harus berupa 5 digit angka.')
            ->assertPathIs('/dashboard/users-and-access/user-addresses/create');

        expect(UserAddress::where('user_id', $reporter->id)->count())->toBe(0);
    });
});
