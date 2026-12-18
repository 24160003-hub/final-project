<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $filters = $request->validate([
            'notification_type' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        $user = $request->user();
        $unreadCount = $user->projectNotifications()->count();
        $notifications = $user->projectNotifications()
            ->when(isset($filters['notification_type']), fn ($query) => $query->where('notification_type', $filters['notification_type']))
            ->orderByDesc('notification_time')
            ->orderByDesc('notifications.notification_id')
            ->paginate($filters['per_page'] ?? 20);
        $notifications->through(function (Notification $notification) {
            // user_notifications has no read-state column, so all assigned rows are unread.
            $notification->setAttribute('is_read', false);
            return $notification;
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'data' => $notifications,
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        return response()->json([
            'unread_count' => $request->user()->projectNotifications()->count(),
        ]);
    }

    public function read(Request $request, int $notification): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $user = $request->user();
        $assigned = $user->projectNotifications()
            ->where('notifications.notification_id', $notification)
            ->exists();

        if (! $assigned) {
            return response()->json(['message' => 'الإشعار غير موجود في قائمة حسابك.'], 404);
        }

        // The pivot has no is_read flag. Detach only this recipient assignment;
        // the shared notification row and assignments for other users remain.
        $user->projectNotifications()->detach($notification);

        return response()->json([
            'message' => 'تم تأكيد قراءة الإشعار وإزالته من قائمة الوارد لهذا الحساب.',
            'notification_id' => $notification,
            'is_read' => true,
            'unread_count' => $user->projectNotifications()->count(),
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $user = $request->user();
        $count = $user->projectNotifications()->count();
        $user->projectNotifications()->detach();

        return response()->json([
            'message' => 'تم تأكيد قراءة الإشعارات وإزالتها من قائمة الوارد لهذا الحساب.',
            'marked_read' => $count,
            'unread_count' => 0,
        ]);
    }

    private function customer(Request $request): \App\Models\Customer|JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== 'customer') {
            return response()->json(['message' => 'هذا المسار مخصص لحسابات العملاء.'], 403);
        }

        $customer = \App\Models\Customer::query()->find($user->id);
        if (! $customer) {
            return response()->json(['message' => 'ملف العميل غير موجود.'], 404);
        }
        if ($user->isSuspended()) {
            return response()->json(['message' => 'الحساب غير نشط.'], 403);
        }

        return $customer;
    }
}
