<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = Notification::withCount('users')
            ->orderByDesc('notification_time')
            ->orderByDesc('notification_id')
            ->paginate(15);

        // المستخدمون المتاحون لاستقبال الإشعارات
        $users = User::query()
            ->select('id', 'name', 'email', 'user_type')
            ->orderBy('name')
            ->get();

        // أنواع الحسابات الموجودة فعليًا
        $audiences = User::query()
            ->whereNotNull('user_type')
            ->where('user_type', '!=', '')
            ->distinct()
            ->orderBy('user_type')
            ->pluck('user_type');

        $stats = [
            'total' => Notification::count(),
            'assignments' => DB::table('user_notifications')->count(),
            'displayed' => $notifications->count(),
        ];

        return view('admin.notifications.notifications', compact(
            'notifications',
            'users',
            'audiences',
            'stats'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedAudiences = User::query()
            ->whereNotNull('user_type')
            ->where('user_type', '!=', '')
            ->distinct()
            ->pluck('user_type')
            ->prepend('all')
            ->all();

        $data = $request->validate([
            'notification_title' => [
                'required',
                'string',
                'max:255',
            ],

            'content' => [
                'required',
                'string',
            ],

            'notification_type' => [
                'required',
                'string',
                'max:100',
            ],

            'notification_time' => [
                'required',
                'date',
            ],

            'audience' => [
                'required',
                Rule::in($allowedAudiences),
            ],

            'user_ids' => [
                'nullable',
                'array',
            ],

            'user_ids.*' => [
                'integer',
                'exists:users,id',
            ],
        ]);

        $selectedIds = array_values(array_unique(
            array_map('intval', $data['user_ids'] ?? [])
        ));

        // تحديد المستخدمين الذين ينتمون إلى الفئة المستهدفة
        $eligibleQuery = User::query();

        if ($data['audience'] !== 'all') {
            $eligibleQuery->where('user_type', $data['audience']);
        }

        $eligibleIds = $eligibleQuery->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // منع اختيار مستخدم خارج الفئة المستهدفة
        if (array_diff($selectedIds, $eligibleIds)) {
            return back()
                ->withErrors([
                    'user_ids' => 'المستخدم المحدد لا ينتمي إلى الفئة المستهدفة.',
                ])
                ->withInput();
        }

        // عند عدم اختيار مستخدمين محددين، يُرسل الإشعار للفئة كاملة
        $recipientIds = $selectedIds ?: $eligibleIds;

        if (empty($recipientIds)) {
            return back()
                ->withErrors([
                    'audience' => 'لا يوجد مستخدمون ضمن الفئة المختارة.',
                ])
                ->withInput();
        }

        unset($data['audience'], $data['user_ids']);

        DB::transaction(function () use ($data, $recipientIds) {
            $notification = Notification::create($data);
            $notification->users()->sync($recipientIds);
        });

        return redirect()
            ->route('admin.notifications.index')
            ->with('success', 'تم إنشاء الإشعار وإسناده إلى ' . count($recipientIds) . ' مستخدم.');
    }

    public function destroy(Notification $notification): RedirectResponse
    {
        DB::transaction(function () use ($notification) {
            // حذف ارتباطات المستلمين أولًا
            $notification->users()->detach();

            $notification->delete();
        });

        return back()->with('success', 'تم حذف الإشعار.');
    }
}
