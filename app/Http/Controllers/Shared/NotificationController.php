<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Services\Shared\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->ajax(), 403, 'Direct access not allowed');

        $notifications = $this->notifications->getUserNotifications(
            $request->user(),
            $request->get('per_page', 15),
            $request->get('filter', 'all')
        );

        return $this->success([
            'data' => $notifications->items(),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function unread(): JsonResponse
    {
        return $this->success([
            'data' => Auth::user()->unreadNotifications()->orderBy('created_at', 'desc')->get(),
        ]);
    }

    public function markAsRead($id): JsonResponse
    {
        if (! $this->notifications->markAsRead(Auth::user(), $id)) {
            return $this->error('Notification not found or already read', 404);
        }

        return $this->success(['unreadCount' => $this->countUnread()]);
    }

    public function markAllAsRead(): JsonResponse
    {
        $this->notifications->markAllAsRead(Auth::user());

        return $this->success(['unreadCount' => $this->countUnread()]);
    }

    public function markMultipleAsRead(Request $request): JsonResponse
    {
        $ids = $request->input('notification_ids');

        if (empty($ids)) {
            return $this->error('No notification IDs provided.', 400);
        }

        $count = $this->notifications->markMultipleAsRead(Auth::user(), $ids);

        return $this->success(['marked_count' => $count, 'unreadCount' => $this->countUnread()]);
    }

    public function destroy($id): JsonResponse
    {
        if (! $this->notifications->deleteNotification(Auth::user(), $id)) {
            return $this->error('Notification not found', 404);
        }

        return $this->success([
            'message' => 'Notification removed successfully',
            'unreadCount' => $this->countUnread(),
        ]);
    }

    public function destroyAll(): JsonResponse
    {
        $deleted = $this->notifications->deleteAllNotifications(Auth::user());

        return $this->success([
            'message' => 'All notifications removed successfully',
            'unreadCount' => $this->countUnread(),
            'totalDeleted' => $deleted,
            'remainingCount' => Auth::user()->notifications()->count(),
        ]);
    }

    public function unreadCount(): JsonResponse
    {
        return $this->success(['count' => $this->countUnread()]);
    }

    private function countUnread(): int
    {
        return $this->notifications->getUnreadCount(Auth::user());
    }

    private function success(array $data): JsonResponse
    {
        return response()->json(['status' => 'success'] + $data);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], $status);
    }
}
