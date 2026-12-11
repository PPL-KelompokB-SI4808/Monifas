<?php

namespace App\Http\Controllers\UsersAndAccess\Users;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\UsersAndAccess\Users\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Display the notification center page or return JSON for AJAX/Alpine.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Notification::class);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        $filter = (string) $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'unread', 'read'], true)) {
            $filter = 'all';
        }

        $type = $request->query('type');
        $typeFilter = is_string($type) && NotificationType::tryFrom($type) !== null ? $type : null;

        $notifications = $this->notificationService
            ->getForUser($user, $filter, 15, $typeFilter)
            ->withQueryString();
        $totalCount = $this->notificationService->getTotalCount($user, $typeFilter);
        $unreadCount = $this->notificationService->getUnreadCount($user, $typeFilter);

        if ($request->wantsJson()) {
            return response()->json([
                'notifications' => $notifications->items(),
                'totalCount' => $totalCount,
                'unreadCount' => $unreadCount,
                'hasMore' => $notifications->hasMorePages(),
            ]);
        }

        return view('pages.dashboard.users-and-access.users.notifications', [
            'notifications' => $notifications,
            'totalCount' => $totalCount,
            'unreadCount' => $unreadCount,
            'currentFilter' => $filter,
            'currentType' => $typeFilter ?? '',
            'notificationTypes' => NotificationType::cases(),
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $notification);

        $this->notificationService->markAsRead($notification);

        if ($request->wantsJson()) {
            $user = $request->user();

            return response()->json([
                'success' => true,
                'unreadCount' => $user !== null ? $this->notificationService->getUnreadCount($user) : 0,
                'totalCount' => $user !== null ? $this->notificationService->getTotalCount($user) : 0,
                'message' => 'Notifikasi telah ditandai sebagai dibaca.',
            ]);
        }

        return back()->with('status', 'Notifikasi telah ditandai sebagai dibaca.');
    }

    /**
     * Mark all notifications of the authenticated user as read.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('viewAny', Notification::class);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        $count = $this->notificationService->markAllAsRead($user);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'count' => $count,
                'unreadCount' => 0,
                'totalCount' => $this->notificationService->getTotalCount($user),
                'message' => 'Semua notifikasi telah ditandai sebagai dibaca.',
            ]);
        }

        return back()->with('status', 'Semua notifikasi telah ditandai sebagai dibaca.');
    }

    /**
     * Delete a single notification.
     */
    public function destroy(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $notification);

        $this->notificationService->delete($notification);

        if ($request->wantsJson()) {
            $user = $request->user();

            return response()->json([
                'success' => true,
                'unreadCount' => $user !== null ? $this->notificationService->getUnreadCount($user) : 0,
                'totalCount' => $user !== null ? $this->notificationService->getTotalCount($user) : 0,
                'message' => 'Notifikasi berhasil dihapus.',
            ]);
        }

        return back()->with('status', 'Notifikasi berhasil dihapus.');
    }

    /**
     * Clear all notifications of the authenticated user.
     */
    public function clearAll(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('viewAny', Notification::class);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        $count = $this->notificationService->clearAll($user);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'count' => $count,
                'unreadCount' => 0,
                'totalCount' => 0,
                'message' => 'Semua notifikasi berhasil dibersihkan.',
            ]);
        }

        return back()->with('status', 'Semua notifikasi berhasil dibersihkan.');
    }
}
