<?php

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\Notification;
use App\Models\User;
use App\Services\UsersAndAccess\Users\NotificationService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

test('UAT-USR-03-01: notification bell and unread badge appear for report status, new assignment, and SLA warning events', function () {
    $service = app(NotificationService::class);

    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $technician = User::factory()->withRole(UserRole::Technician)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $management = User::factory()->withRole(UserRole::Management)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $service->send(
        $reporter,
        NotificationType::ReportStatusChanged,
        'Status Laporan #101 Diperbarui',
        'Laporan kerusakan AC Anda sedang ditangani.',
        '/dashboard/reporting/reports'
    );
    $service->send(
        $technician,
        NotificationType::NewAssignment,
        'Penugasan Baru #202',
        'Anda ditugaskan memperbaiki panel listrik Gedung A.',
        '/dashboard/repair/repairs'
    );
    $service->send(
        $supervisor,
        NotificationType::SlaWarning,
        'Peringatan SLA #303',
        'Laporan prioritas tinggi mendekati batas waktu SLA.',
        '/dashboard/monitoring-and-analytic/dashboard'
    );
    $service->send(
        $management,
        NotificationType::SlaWarning,
        'Peringatan SLA Eskalasi #304',
        'Terdapat keterlambatan penanganan SLA pada Gedung B.',
        '/dashboard/monitoring-and-analytic/dashboard'
    );

    $cases = [
        [$reporter, '/dashboard/reporting/reports', 'Status Laporan #101 Diperbarui'],
        [$technician, '/dashboard/repair/repairs', 'Penugasan Baru #202'],
        [$supervisor, '/dashboard/monitoring-and-analytic/dashboard', 'Peringatan SLA #303'],
        [$management, '/dashboard/monitoring-and-analytic/dashboard', 'Peringatan SLA Eskalasi #304'],
    ];

    $this->browse(function (Browser $browser) use ($cases) {
        foreach ($cases as [$user, $expectedPath, $expectedTitle]) {
            $browser->logout()
                ->visit('/login')
                ->type('#email', $user->email)
                ->type('#password', 'Password123!')
                ->click('@login-submit')
                ->waitForLocation($expectedPath)
                ->waitFor('@notification-bell-badge')
                ->assertSeeIn('@notification-bell-badge', '1')
                ->click('@notification-bell-button')
                ->waitFor('@notification-dropdown-panel')
                ->assertSee($expectedTitle);

            $severeLogs = collect($browser->driver->manage()->getLog('browser'))
                ->where('level', 'SEVERE')
                ->values()
                ->all();
            expect($severeLogs)->toBeEmpty();

            $browser->click('@user-menu-trigger')
                ->waitFor('@logout-button')
                ->click('@logout-button')
                ->waitForLocation('/')
                ->assertGuest();
        }
    });
});

test('UAT-USR-03-02: user can open notification center from bell dropdown, filter unread vs all, and click action link', function () {
    $reporter = User::factory()->withRole(UserRole::FacilityUser)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $unreadNotif = Notification::factory()->unread()->ofType(NotificationType::ReportStatusChanged)->create([
        'user_id' => $reporter->id,
        'title' => 'Notifikasi Belum Dibaca',
        'message' => 'Laporan Anda perlu dicek.',
        'action_url' => '/dashboard/reporting/reports',
    ]);

    $readNotif = Notification::factory()->read()->ofType(NotificationType::SystemAlert)->create([
        'user_id' => $reporter->id,
        'title' => 'Notifikasi Sudah Dibaca',
        'message' => 'Informasi pemeliharaan terjadwal.',
        'action_url' => null,
    ]);

    $this->browse(function (Browser $browser) use ($reporter, $unreadNotif, $readNotif) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $reporter->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/reporting/reports')
            ->click('@notification-bell-button')
            ->waitFor('@notification-dropdown-panel')
            ->click('@notification-view-all-link')
            ->waitForLocation('/dashboard/users-and-access/notifications')
            ->waitFor("@notification-item-{$unreadNotif->id}")
            ->assertSee('Notifikasi Belum Dibaca')
            ->assertSee('Notifikasi Sudah Dibaca');

        // Filter: Belum Dibaca
        $browser->click('@notifications-tab-unread')
            ->waitUntil('new URLSearchParams(window.location.search).get("filter") === "unread"')
            ->assertQueryStringHas('filter', 'unread')
            ->waitFor("@notification-item-{$unreadNotif->id}")
            ->assertSee('Notifikasi Belum Dibaca')
            ->assertMissing("@notification-item-{$readNotif->id}");

        // Filter: Semua
        $browser->click('@notifications-tab-all')
            ->waitForLocation('/dashboard/users-and-access/notifications')
            ->waitFor("@notification-item-{$readNotif->id}")
            ->assertSee('Notifikasi Belum Dibaca')
            ->assertSee('Notifikasi Sudah Dibaca');

        // Click detail/action link -> marks as read and navigates to action_url
        $browser->click("@notification-detail-{$unreadNotif->id}")
            ->waitForLocation('/dashboard/reporting/reports');

        $unreadNotif->refresh();
        expect($unreadNotif->is_read)->toBeTrue();
        expect($unreadNotif->read_at)->not->toBeNull();
    });
});

test('UAT-USR-03-03: mark as read updates visual state, decrements bell badge, and persists is_read and read_at in DB', function () {
    $technician = User::factory()->withRole(UserRole::Technician)->create([
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $notifOne = Notification::factory()->unread()->ofType(NotificationType::NewAssignment)->create([
        'user_id' => $technician->id,
        'title' => 'Tugas Pertama',
    ]);

    $notifTwo = Notification::factory()->unread()->ofType(NotificationType::NewAssignment)->create([
        'user_id' => $technician->id,
        'title' => 'Tugas Kedua',
    ]);

    $this->browse(function (Browser $browser) use ($technician, $notifOne, $notifTwo) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $technician->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/repair/repairs')
            ->visit('/dashboard/users-and-access/notifications')
            ->waitFor("@notification-mark-read-{$notifOne->id}")
            ->assertSeeIn('@notification-bell-badge', '2')
            ->click("@notification-mark-read-{$notifOne->id}")
            ->waitUntilMissing("@notification-mark-read-{$notifOne->id}")
            ->pause(300)
            ->waitUntilMissing('[aria-busy="true"]')
            ->assertSeeIn('@notification-bell-badge', '1')
            ->assertPresent("@notification-mark-read-{$notifTwo->id}");

        $notifOne->refresh();
        $notifTwo->refresh();

        expect($notifOne->is_read)->toBeTrue();
        expect($notifOne->read_at)->not->toBeNull();
        expect($notifTwo->is_read)->toBeFalse();
        expect($notifTwo->read_at)->toBeNull();
    });
});

test('UAT-USR-03-04: deleting one notification and clearing all for user A does not affect user B notifications', function () {
    $userA = User::factory()->withRole(UserRole::FacilityUser)->create([
        'email' => 'user.a.notif@monifas.id',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $userB = User::factory()->withRole(UserRole::FacilityUser)->create([
        'email' => 'user.b.notif@monifas.id',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $notifA1 = Notification::factory()->unread()->create([
        'user_id' => $userA->id,
        'title' => 'Notif A1 Dihapus Satuan',
    ]);
    $notifA2 = Notification::factory()->unread()->create([
        'user_id' => $userA->id,
        'title' => 'Notif A2 Dibersihkan Semua',
    ]);

    $notifB = Notification::factory()->unread()->create([
        'user_id' => $userB->id,
        'title' => 'Notif B Tetap Utuh',
    ]);

    $this->browse(function (Browser $browser) use ($userA, $userB, $notifA1, $notifA2, $notifB) {
        $browser->logout()
            ->visit('/login')
            ->type('#email', $userA->email)
            ->type('#password', 'Password123!')
            ->click('@login-submit')
            ->waitForLocation('/dashboard/reporting/reports')
            ->visit('/dashboard/users-and-access/notifications')
            ->waitFor("@notification-delete-{$notifA1->id}")
            ->assertDontSee('Notif B Tetap Utuh');

        // Delete single notification for User A
        $browser->click("@notification-delete-{$notifA1->id}")
            ->waitUntilMissing("@notification-item-{$notifA1->id}")
            ->pause(300)
            ->waitUntilMissing('[aria-busy="true"]')
            ->assertPresent("@notification-item-{$notifA2->id}");

        $this->assertDatabaseMissing('notifications', ['id' => $notifA1->id]);
        $this->assertDatabaseHas('notifications', ['id' => $notifB->id, 'user_id' => $userB->id]);

        // Clear all notifications for User A
        $browser->click('@notifications-clear-all-btn')
            ->waitFor('@notifications-empty-state')
            ->pause(300)
            ->waitUntilMissing('[aria-busy="true"]')
            ->assertMissing("@notification-item-{$notifA2->id}");

        expect(Notification::where('user_id', $userA->id)->count())->toBe(0);
        $this->assertDatabaseHas('notifications', [
            'id' => $notifB->id,
            'user_id' => $userB->id,
            'title' => 'Notif B Tetap Utuh',
        ]);
    });
});
